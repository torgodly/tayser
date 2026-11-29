<?php

declare(strict_types=1);

use App\Actions\Activation\ActivateCustomer;
use App\Actions\Activation\AssignActivationRequest;
use App\Actions\Activation\ExpireDocumentRequests;
use App\Actions\Activation\ExtendDocumentDeadline;
use App\Actions\Activation\RejectActivationRequest;
use App\Actions\Activation\RequestActivationDocument;
use App\Enums\Activation\ActivationRejectionReason;
use App\Enums\Activation\DocumentType;
use App\Enums\Identity\BankRole;
use App\Models\ActivationRequest;
use App\Models\Bank;
use App\Models\DocumentRequest;
use App\States\Activation\UnderReview;
use Illuminate\Auth\Access\AuthorizationException;
use Tests\Support\ActivationScenario;

/**
 * The assignee is checked again on the locked row (QA M2): a decision made from a page loaded
 * before a manager moved the request to a colleague must not apply.
 */
beforeEach(function (): void {
    $this->bank = Bank::factory()->create(['code' => 'JMH']);
    $this->officer = ActivationScenario::officer($this->bank);
    $this->colleague = ActivationScenario::officer($this->bank);
    $this->manager = staffMember(BankRole::Manager, $this->bank);
});

it('refuses a decision by the former assignee once the request was moved to a colleague', function (string $decision): void {
    $stale = ActivationScenario::inReview($this->officer);
    AssignActivationRequest::run($this->manager, ActivationRequest::query()->findOrFail($stale->id), $this->colleague);

    $decide = fn () => match ($decision) {
        'activate' => ActivateCustomer::run($this->officer, $stale),
        'reject' => RejectActivationRequest::run($this->officer, $stale, ActivationRejectionReason::DataMismatch),
        'request a document' => RequestActivationDocument::run($this->officer, $stale, DocumentType::SalaryStatement),
    };

    expect($decide)->toThrow(AuthorizationException::class);

    $fresh = $stale->fresh();
    expect($fresh?->status)->toBeInstanceOf(UnderReview::class)
        ->and($fresh?->isAssignedTo($this->colleague))->toBeTrue()
        ->and($fresh?->decided_at)->toBeNull()
        ->and(DocumentRequest::query()->count())->toBe(0);
})->with(['activate', 'reject', 'request a document']);

it('refuses extending a document deadline by the former assignee', function (): void {
    $document = RequestActivationDocument::run($this->officer, ActivationScenario::inReview($this->officer), DocumentType::SalaryStatement);
    $this->travel(6)->days();
    ExpireDocumentRequests::run();
    $stale = DocumentRequest::query()->with('activationRequest')->findOrFail($document->id);
    AssignActivationRequest::run($this->manager, ActivationRequest::query()->findOrFail($document->activation_request_id), $this->colleague);

    expect(fn () => ExtendDocumentDeadline::run($this->officer, $stale))->toThrow(AuthorizationException::class)
        ->and($stale->fresh()?->extended_at)->toBeNull();
});
