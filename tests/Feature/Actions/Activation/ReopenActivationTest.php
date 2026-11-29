<?php

declare(strict_types=1);

use App\Actions\Activation\ActivateCustomer;
use App\Actions\Activation\AssignActivationRequest;
use App\Actions\Activation\EscalateOverdueActivations;
use App\Actions\Activation\ProposeActivationReopen;
use App\Actions\Activation\RejectActivationRequest;
use App\Actions\Activation\RequestActivationDocument;
use App\Actions\Activation\SubmitActivationRequest;
use App\Actions\Governance\DecideApproval;
use App\Enums\Activation\ActivationAlert;
use App\Enums\Activation\ActivationRefusalReason;
use App\Enums\Activation\ActivationRejectionReason;
use App\Enums\Activation\DocumentType;
use App\Enums\Governance\ApprovalDecision;
use App\Enums\Governance\ApprovalStatus;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\BankRole;
use App\Enums\Identity\TayserRole;
use App\Exceptions\Activation\ActivationRefused;
use App\Exceptions\Governance\SelfApprovalNotAllowed;
use App\Models\AuditEntry;
use App\Models\Bank;
use App\Models\BankCustomerRecord;
use App\Notifications\Activation\ActivationRequestNotification;
use App\States\Activation\Rejected;
use App\States\Activation\UnderReview;
use App\States\Customers\Active;
use App\States\Customers\PendingActivation;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;
use Tests\Support\ActivationScenario;

beforeEach(function (): void {
    $this->bank = Bank::factory()->create(['code' => 'JMH']);
    $this->officer = ActivationScenario::officer($this->bank);
    $this->manager = staffMember(BankRole::Manager, $this->bank);
    $this->request = RejectActivationRequest::run($this->officer, ActivationScenario::inReview($this->officer), ActivationRejectionReason::DataMismatch);
});

it('reopens a rejection once a manager approves: back to review, same officer, new 24 hours (B2-11)', function (): void {
    $this->travel(1)->day();
    $this->freezeSecond();
    $approval = ProposeActivationReopen::run($this->officer, $this->request, 'وصل إثبات الهوية بعد الرفض');

    expect($approval->approverOrganization->is($this->bank))->toBeTrue()
        ->and($this->request->refresh()->status)->toBeInstanceOf(Rejected::class);

    DecideApproval::run($this->manager, $approval, ApprovalDecision::Approve);

    $request = $this->request->refresh();
    expect($request->status)->toBeInstanceOf(UnderReview::class)
        ->and($request->isAssignedTo($this->officer))->toBeTrue()
        ->and($request->reopened_by_id)->toBe($this->manager->id)
        ->and($request->due_at->equalTo(now()->addHours(24)))->toBeTrue()
        ->and($request->rejection_reason)->toBeNull()
        ->and($request->customer->status)->toBeInstanceOf(PendingActivation::class)
        ->and(sms()->lastMessageTo($request->customer->phone->formatE164()))->toContain('قيد المراجعة')
        ->and(AuditEntry::query()->where('event', AuditEvent::ActivationReopened->value)->sole()->properties['reason'])->toBe('وصل إثبات الهوية بعد الرفض');
});

it('lets only a different manager of the same bank approve a reopen', function (): void {
    $approval = ProposeActivationReopen::run($this->manager, $this->request, 'Late document arrived');

    expect(fn () => DecideApproval::run($this->manager, $approval, ApprovalDecision::Approve))->toThrow(SelfApprovalNotAllowed::class)
        ->and(fn () => DecideApproval::run($this->officer, $approval, ApprovalDecision::Approve))->toThrow(AuthorizationException::class)
        ->and(fn () => DecideApproval::run(staffMember(BankRole::SystemAdmin, $this->bank), $approval, ApprovalDecision::Approve))->toThrow(AuthorizationException::class)
        ->and(fn () => DecideApproval::run(staffMember(BankRole::Manager), $approval, ApprovalDecision::Approve))
        ->toThrow(fn (AuthorizationException $denied) => expect($denied->status())->toBe(404))
        ->and(DecideApproval::run(staffMember(BankRole::Manager, $this->bank), $approval, ApprovalDecision::Approve)->status)->toBe(ApprovalStatus::Approved);
});

it('keeps proposing to the bank\'s reviewers: never Tayser, a collection officer or another bank', function (): void {
    expect(fn () => ProposeActivationReopen::run(staffMember(TayserRole::GeneralManager), $this->request, 'Tayser wants it'))->toThrow(AuthorizationException::class)
        ->and(fn () => ProposeActivationReopen::run(staffMember(BankRole::CollectionOfficer, $this->bank), $this->request, 'Not my job'))->toThrow(AuthorizationException::class)
        ->and(fn () => ProposeActivationReopen::run(ActivationScenario::officer(), $this->request, 'Other bank'))->toThrow(AuthorizationException::class);
});

it('allows reopening only within 7 days of the rejection, also when the approval comes late', function (): void {
    $this->travel(6)->days();
    $approval = ProposeActivationReopen::run($this->officer, $this->request, 'Late document arrived');
    $this->travel(2)->days();

    expect(fn () => DecideApproval::run($this->manager, $approval, ApprovalDecision::Approve))->toThrow(fn (ActivationRefused $refused) => expect($refused->reason)->toBe(ActivationRefusalReason::ReopenWindowClosed))
        ->and($this->request->refresh()->status)->toBeInstanceOf(Rejected::class)
        ->and(fn () => ProposeActivationReopen::run($this->officer, $this->request, 'Too late'))->toThrow(ActivationRefused::class);
});

it('refuses to reopen a request that is not rejected, or when the customer already applied again', function (): void {
    $open = ActivationScenario::inReview($this->officer);
    SubmitActivationRequest::run($this->request->customer->refresh(), ActivationScenario::submission($this->bank));

    expect(fn () => ProposeActivationReopen::run($this->officer, $open, 'Not rejected'))->toThrow(fn (ActivationRefused $refused) => expect($refused->reason)->toBe(ActivationRefusalReason::WrongStep))
        ->and(fn () => ProposeActivationReopen::run($this->officer, $this->request, 'Already applied again'))->toThrow(fn (ActivationRefused $refused) => expect($refused->reason)->toBe(ActivationRefusalReason::RequestAlreadyOpen));
});

it('escalates requests past 24 hours to the bank managers once, and never while the customer holds the step (B2-09)', function (): void {
    Notification::fake();
    $overdue = ActivationScenario::submitted($this->bank);
    $waiting = RequestActivationDocument::run($this->officer, ActivationScenario::inReview($this->officer), DocumentType::SalaryStatement)->activationRequest;
    $otherBankManager = staffMember(BankRole::Manager);
    ActivationScenario::submitted($otherBankManager->organization);

    expect(EscalateOverdueActivations::run())->toBe(0);

    $this->travel(25)->hours();
    expect(EscalateOverdueActivations::run())->toBe(2)
        ->and(EscalateOverdueActivations::run())->toBe(0)
        ->and($overdue->refresh()->escalated_at)->not->toBeNull()
        ->and($overdue->isOverdue(now()))->toBeTrue()
        ->and($waiting->refresh()->escalated_at)->toBeNull();
    Notification::assertSentToTimes($this->manager, ActivationRequestNotification::class, 1);
    Notification::assertSentTo($otherBankManager, ActivationRequestNotification::class, fn ($n) => $n->alert === ActivationAlert::Overdue);
    Notification::assertNotSentTo($this->officer, ActivationRequestNotification::class, fn ($n) => $n->alert === ActivationAlert::Overdue);

    $this->artisan('activation:escalate-overdue')->expectsOutputToContain('Escalated 0')->assertSuccessful();
});

it('refuses to reopen once the customer applied to another bank since, so one bank never activates another bank\'s customer (QA H1)', function (): void {
    $customer = $this->request->customer;
    $approval = ProposeActivationReopen::run($this->officer, $this->request, 'Proposed before the customer moved');
    $otherBank = Bank::factory()->create(['code' => 'WHD']);
    $otherOfficer = ActivationScenario::officer($otherBank);
    BankCustomerRecord::factory()->for($otherBank)->create(['national_id_hash' => $customer->national_id_hash, 'name' => ActivationScenario::NAME, 'account_number' => ActivationScenario::ACCOUNT]);
    $atOtherBank = SubmitActivationRequest::run($customer->refresh(), ActivationScenario::submission($otherBank));
    RejectActivationRequest::run($otherOfficer, AssignActivationRequest::run($otherOfficer, $atOtherBank), ActivationRejectionReason::DataMismatch);

    expect(fn () => DecideApproval::run($this->manager, $approval, ApprovalDecision::Approve))
        ->toThrow(fn (ActivationRefused $refused) => expect($refused->reason)->toBe(ActivationRefusalReason::CustomerChangedBank))
        ->and($this->request->refresh()->status)->toBeInstanceOf(Rejected::class)
        ->and($customer->refresh()->bank_id)->toBe($otherBank->id);
});

it('refuses to propose a reopen for a customer who now belongs to another bank (QA H1)', function (): void {
    $customer = $this->request->customer;
    $customer->forceFill(['bank_id' => Bank::factory()->create()->id])->save();

    expect(fn () => ProposeActivationReopen::run($this->officer, $this->request, 'Customer moved'))
        ->toThrow(fn (ActivationRefused $refused) => expect($refused->reason)->toBe(ActivationRefusalReason::CustomerChangedBank));
});

it('binds the customer to the bank whose request completes the activation (QA H1)', function (): void {
    $request = ActivationScenario::inReview($this->officer);
    $request->customer->forceFill(['bank_id' => Bank::factory()->create()->id])->save();

    $customer = ActivateCustomer::run($this->officer, $request)->customer->refresh();

    expect($customer->bank_id)->toBe($this->bank->id)
        ->and($customer->status)->toBeInstanceOf(Active::class);
});
