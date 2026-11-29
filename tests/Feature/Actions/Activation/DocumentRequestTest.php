<?php

declare(strict_types=1);

use App\Actions\Activation\ActivateCustomer;
use App\Actions\Activation\ExpireDocumentRequests;
use App\Actions\Activation\ExtendDocumentDeadline;
use App\Actions\Activation\RejectActivationRequest;
use App\Actions\Activation\RequestActivationDocument;
use App\Actions\Activation\UploadActivationDocument;
use App\Enums\Activation\ActivationAlert;
use App\Enums\Activation\ActivationRefusalReason;
use App\Enums\Activation\ActivationRejectionReason;
use App\Enums\Activation\DocumentRequestStatus;
use App\Enums\Activation\DocumentType;
use App\Enums\Activation\MatchOutcome;
use App\Enums\Identity\TayserRole;
use App\Exceptions\Activation\ActivationRefused;
use App\Models\Bank;
use App\Models\Customer;
use App\Notifications\Activation\ActivationRequestNotification;
use App\States\Activation\Activated;
use App\States\Activation\AwaitingDocument;
use App\States\Activation\Rejected;
use App\States\Activation\UnderReview;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Support\ActivationScenario;

beforeEach(function (): void {
    Storage::fake('local');
    $this->bank = Bank::factory()->create(['code' => 'JMH']);
    $this->officer = ActivationScenario::officer($this->bank);
});

function refusedWith(ActivationRefusalReason $reason): Closure
{
    return fn (ActivationRefused $refused) => expect($refused->reason)->toBe($reason);
}

it('asks the customer for a document due in 5 days, Tripoli time, and stops the clock (GS2-05)', function (): void {
    $this->travelTo(now()->setTimezone('Africa/Tripoli')->setTime(23, 30)->utc());
    $request = ActivationScenario::inReview($this->officer, ['name' => 'سالم علي الورفلي']);

    $document = RequestActivationDocument::run($this->officer, $request, DocumentType::IdentityProof);

    expect($document->status)->toBe(DocumentRequestStatus::Requested)
        ->and($document->due_at->equalTo(now()->addDays(5)))->toBeTrue()
        ->and($document->due_at->getTimezone()->getName())->toBe('UTC')
        ->and($request->refresh()->status)->toBeInstanceOf(AwaitingDocument::class)
        ->and($request->deadline_paused_at)->not->toBeNull()
        ->and(sms()->lastMessageTo($request->customer->phone->formatE164()))->toContain('إثبات هوية');
});

it('requires a note for "another document"', function (): void {
    $request = ActivationScenario::inReview($this->officer);

    expect(fn () => RequestActivationDocument::run($this->officer, $request, DocumentType::Other))->toThrow(refusedWith(ActivationRefusalReason::NoteRequired))
        ->and(RequestActivationDocument::run($this->officer, $request, DocumentType::Other, 'شهادة الراتب مختومة')->note)->toBe('شهادة الراتب مختومة');
});

it('returns the request to the officer once the document arrives, matched again with the clock resumed', function (): void {
    Notification::fake();
    $this->freezeSecond();
    $request = ActivationScenario::inReview($this->officer, ['name' => 'سالم علي الورفلي']);
    $due = $request->due_at;
    $document = RequestActivationDocument::run($this->officer, $request, DocumentType::IdentityProof);
    $request->bank->customerRecords()->update(['name' => ActivationScenario::NAME]);
    $this->travel(3)->days();

    $uploaded = UploadActivationDocument::run($request->customer, $document, UploadedFile::fake()->create('passport.pdf', 200, 'application/pdf'));

    $request->refresh();
    expect($uploaded->status)->toBe(DocumentRequestStatus::Uploaded)
        ->and($uploaded->file_name)->toBe('passport.pdf')
        ->and(Storage::disk('local')->exists((string) $uploaded->file_path))->toBeTrue()
        ->and($request->status)->toBeInstanceOf(UnderReview::class)
        ->and($request->match_outcome)->toBe(MatchOutcome::Matched)
        ->and($request->due_at->equalTo($due->addDays(3)))->toBeTrue()
        ->and(ActivateCustomer::run($this->officer, $request)->status)->toBeInstanceOf(Activated::class);
    Notification::assertSentTo($this->officer, ActivationRequestNotification::class, fn ($n) => $n->alert === ActivationAlert::DocumentUploaded);
});

it('refuses uploads from another customer, of the wrong kind, or after the deadline', function (): void {
    $request = ActivationScenario::inReview($this->officer);
    $document = RequestActivationDocument::run($this->officer, $request, DocumentType::SalaryStatement);
    $pdf = UploadedFile::fake()->create('statement.pdf', 100, 'application/pdf');

    expect(fn () => UploadActivationDocument::run(Customer::factory()->create(), $document, $pdf))->toThrow(AuthorizationException::class)
        ->and(fn () => UploadActivationDocument::run($request->customer, $document, UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload')))
        ->toThrow(refusedWith(ActivationRefusalReason::InvalidDocument))
        ->and(fn () => UploadActivationDocument::run($request->customer, $document, UploadedFile::fake()->create('huge.pdf', 11 * 1024, 'application/pdf')))
        ->toThrow(refusedWith(ActivationRefusalReason::InvalidDocument));

    $this->travel(5)->days();
    expect(fn () => UploadActivationDocument::run($request->customer, $document, $pdf))->toThrow(refusedWith(ActivationRefusalReason::WrongStep));
});

it('expires overdue documents and hands the request back to its officer, once (B-2.3)', function (): void {
    Notification::fake();
    $request = ActivationScenario::inReview($this->officer);
    $document = RequestActivationDocument::run($this->officer, $request, DocumentType::SalaryStatement);

    expect(ExpireDocumentRequests::run())->toBe(0);

    $this->travel(5)->days();
    expect(ExpireDocumentRequests::run())->toBe(1)
        ->and(ExpireDocumentRequests::run())->toBe(0)
        ->and($document->refresh()->status)->toBe(DocumentRequestStatus::Expired)
        ->and($request->refresh()->status)->toBeInstanceOf(UnderReview::class);
    Notification::assertSentToTimes($this->officer, ActivationRequestNotification::class, 1);

    $this->artisan('activation:expire-documents')->expectsOutputToContain('Expired 0 document request(s).')->assertSuccessful();
});

it('lets the officer extend an expired document by 2 days, once, or close the request as incomplete', function (): void {
    $request = ActivationScenario::inReview($this->officer);
    $document = RequestActivationDocument::run($this->officer, $request, DocumentType::SalaryStatement);

    expect(fn () => ExtendDocumentDeadline::run($this->officer, $document))->toThrow(refusedWith(ActivationRefusalReason::WrongStep));

    $this->travel(5)->days();
    ExpireDocumentRequests::run();
    $this->freezeSecond();
    $extended = ExtendDocumentDeadline::run($this->officer, $document->refresh());

    expect($extended->status)->toBe(DocumentRequestStatus::Requested)
        ->and($extended->due_at->equalTo(now()->addDays(2)))->toBeTrue()
        ->and($request->refresh()->status)->toBeInstanceOf(AwaitingDocument::class);

    $this->travel(2)->days();
    ExpireDocumentRequests::run();
    expect(fn () => ExtendDocumentDeadline::run($this->officer, $document->refresh()))->toThrow(refusedWith(ActivationRefusalReason::DocumentAlreadyExtended))
        ->and(RejectActivationRequest::run($this->officer, $request->refresh(), ActivationRejectionReason::Incomplete)->status)->toBeInstanceOf(Rejected::class);
});

it('keeps document steps with the assigned officer of the bank', function (): void {
    $request = ActivationScenario::inReview($this->officer);

    expect(fn () => RequestActivationDocument::run(staffMember(TayserRole::Operations), $request, DocumentType::SalaryStatement))->toThrow(AuthorizationException::class)
        ->and(fn () => RequestActivationDocument::run(ActivationScenario::officer(), $request, DocumentType::SalaryStatement))
        ->toThrow(fn (AuthorizationException $denied) => expect($denied->status())->toBe(404));
});

it('expires a document by locking the request before the document, like upload and extend (QA L2)', function (): void {
    RequestActivationDocument::run($this->officer, ActivationScenario::inReview($this->officer), DocumentType::SalaryStatement);
    $this->travel(6)->days();
    $tables = [];
    DB::listen(function ($query) use (&$tables): void {
        if (preg_match('/^(select|update)\b.*?"(activation_requests|document_requests)"/i', $query->sql, $match) === 1) {
            $tables[] = $match[1].' '.$match[2];
        }
    });

    expect(ExpireDocumentRequests::run())->toBe(1)
        ->and(array_values(array_unique(array_slice($tables, 1))))->toBe(['select activation_requests', 'select document_requests', 'update document_requests', 'update activation_requests']);
});
