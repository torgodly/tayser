<?php

declare(strict_types=1);

use App\Actions\Activation\AssignActivationRequest;
use App\Actions\Activation\RejectActivationRequest;
use App\Actions\Activation\SubmitActivationRequest;
use App\Enums\Activation\ActivationAlert;
use App\Enums\Activation\ActivationRefusalReason;
use App\Enums\Activation\ActivationRejectionReason;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\BankRole;
use App\Enums\Identity\TayserRole;
use App\Exceptions\Activation\ActivationRefused;
use App\Models\AuditEntry;
use App\Models\Bank;
use App\Models\User;
use App\Notifications\Activation\ActivationRequestNotification;
use App\States\Activation\Rejected;
use App\States\Activation\UnderReview;
use App\States\Customers\Rejected as CustomerRejected;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;
use Tests\Support\ActivationScenario;

beforeEach(function (): void {
    $this->bank = Bank::factory()->create(['code' => 'JMH']);
    $this->officer = ActivationScenario::officer($this->bank);
    $this->manager = staffMember(BankRole::Manager, $this->bank);
});

it('lets an officer claim an unassigned request, once', function (): void {
    $request = ActivationScenario::submitted($this->bank);

    $claimed = AssignActivationRequest::run($this->officer, $request);

    expect($claimed->status)->toBeInstanceOf(UnderReview::class)
        ->and($claimed->isAssignedTo($this->officer))->toBeTrue()
        ->and(AssignActivationRequest::run($this->officer, $claimed)->assigned_at?->equalTo($claimed->assigned_at))->toBeTrue()
        ->and(fn () => AssignActivationRequest::run(staffMember(BankRole::ActivationOfficer, $this->bank), $claimed))
        ->toThrow(fn (ActivationRefused $refused) => expect($refused->reason)->toBe(ActivationRefusalReason::AssignedToColleague))
        ->and(AuditEntry::query()->where('event', AuditEvent::ActivationAssigned->value)->count())->toBe(1);
});

it('lets the manager distribute and reassign requests to officers, who are notified', function (): void {
    Notification::fake();
    $request = AssignActivationRequest::run($this->officer, ActivationScenario::submitted($this->bank));
    $colleague = staffMember(BankRole::ActivationOfficer, $this->bank);

    $reassigned = AssignActivationRequest::run($this->manager, $request, $colleague);

    expect($reassigned->isAssignedTo($colleague))->toBeTrue();
    Notification::assertSentTo($colleague, ActivationRequestNotification::class, fn ($n) => $n->alert === ActivationAlert::Assigned);
    Notification::assertNotSentTo($this->officer, ActivationRequestNotification::class);
});

it('assigns only to active activation reviewers of the same bank', function (): void {
    $request = ActivationScenario::submitted($this->bank);
    $suspended = User::factory()->withRole(BankRole::ActivationOfficer, $this->bank)->suspended()->create();

    foreach ([staffMember(BankRole::CollectionOfficer, $this->bank), ActivationScenario::officer(), $suspended] as $ineligible) {
        expect(fn () => AssignActivationRequest::run($this->manager, $request, $ineligible))
            ->toThrow(fn (ActivationRefused $refused) => expect($refused->reason)->toBe(ActivationRefusalReason::OfficerNotEligible));
    }
});

it('refuses assignment to officers, Tayser and other banks', function (): void {
    $request = ActivationScenario::submitted($this->bank);
    $colleague = staffMember(BankRole::ActivationOfficer, $this->bank);

    expect(fn () => AssignActivationRequest::run($this->officer, $request, $colleague))->toThrow(AuthorizationException::class)
        ->and(fn () => AssignActivationRequest::run(staffMember(TayserRole::GeneralManager), $request))->toThrow(AuthorizationException::class)
        ->and(fn () => AssignActivationRequest::run(staffMember(BankRole::Manager), $request, $colleague))
        ->toThrow(fn (AuthorizationException $denied) => expect($denied->status())->toBe(404));
});

it('rejects with a reason that reaches the customer, who may apply again (B2-05, GS2-07)', function (): void {
    $request = ActivationScenario::inReview($this->officer);

    $rejected = RejectActivationRequest::run($this->officer, $request, ActivationRejectionReason::AccountBlocked);

    $customer = $rejected->customer->refresh();
    expect($rejected->status)->toBeInstanceOf(Rejected::class)
        ->and($rejected->rejection_reason)->toBe(ActivationRejectionReason::AccountBlocked)
        ->and($rejected->decided_by_id)->toBe($this->officer->id)
        ->and($customer->status)->toBeInstanceOf(CustomerRejected::class)
        ->and(sms()->lastMessageTo($customer->phone->formatE164()))->toContain('الحساب موقوف أو عليه حجز')
        ->and(AuditEntry::query()->where('event', AuditEvent::ActivationRejected->value)->sole()->properties['after']['rejection_reason'])->toBe('account_blocked')
        ->and(SubmitActivationRequest::run($customer, ActivationScenario::submission($this->bank))->status->getValue())->toBe('submitted');
});

it('requires a written note for "other" and sends that note', function (): void {
    $request = ActivationScenario::inReview($this->officer);

    expect(fn () => RejectActivationRequest::run($this->officer, $request, ActivationRejectionReason::Other, '  '))
        ->toThrow(fn (ActivationRefused $refused) => expect($refused->reason)->toBe(ActivationRefusalReason::NoteRequired));

    $rejected = RejectActivationRequest::run($this->officer, $request, ActivationRejectionReason::Other, 'جهة العمل غير معتمدة');
    expect($rejected->rejection_note)->toBe('جهة العمل غير معتمدة')
        ->and(sms()->lastMessageTo($rejected->customer->phone->formatE164()))->toContain('جهة العمل غير معتمدة');
});

it('rejects a non-customer clearly (B2-07) and never twice', function (): void {
    $customer = ActivationScenario::customer($this->bank, onFile: false);
    $request = AssignActivationRequest::run($this->officer, SubmitActivationRequest::run($customer, ActivationScenario::submission($this->bank)));

    RejectActivationRequest::run($this->officer, $request, ActivationRejectionReason::NotBankCustomer);

    expect(fn () => RejectActivationRequest::run($this->officer, $request->refresh(), ActivationRejectionReason::DataMismatch))
        ->toThrow(fn (ActivationRefused $refused) => expect($refused->reason)->toBe(ActivationRefusalReason::WrongStep));
});

it('lets only the assigned officer reject', function (): void {
    $request = ActivationScenario::inReview($this->officer);

    expect(fn () => RejectActivationRequest::run($this->manager, $request, ActivationRejectionReason::DataMismatch))->toThrow(AuthorizationException::class)
        ->and(fn () => RejectActivationRequest::run(staffMember(TayserRole::RiskCompliance), $request, ActivationRejectionReason::DataMismatch))->toThrow(AuthorizationException::class)
        ->and($request->refresh()->status)->toBeInstanceOf(UnderReview::class);
});
