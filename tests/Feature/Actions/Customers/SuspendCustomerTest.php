<?php

declare(strict_types=1);

use App\Actions\Customers\ReinstateCustomer;
use App\Actions\Customers\SuspendCustomer;
use App\Contracts\Customers\CustomerCapacity;
use App\Contracts\Customers\DeductionActivity;
use App\Enums\Customers\CustomerRefusalReason;
use App\Enums\Customers\CustomerSuspensionReason;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\BankRole;
use App\Enums\Identity\TayserRole;
use App\Enums\Organizations\BankLimitPolicy;
use App\Events\Customers\CustomerSuspended;
use App\Exceptions\Customers\CustomerActionRefused;
use App\Models\AuditEntry;
use App\Models\Bank;
use App\Models\Customer;
use App\Models\TayserOrganization;
use App\Notifications\Customers\CustomerSuspendedNotification;
use App\States\Customers\Active;
use App\States\Customers\Suspended;
use App\Support\Money\Lyd;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;

beforeEach(function (): void {
    $this->bank = Bank::factory()->create();
    $this->officer = staffMember(BankRole::ActivationOfficer, $this->bank);
    $this->customer = Customer::factory()->active($this->bank)->create();
});

it('suspends a customer with a reason: no new purchases, open orders cancelled via the event (GS11-03)', function (): void {
    Event::fake([CustomerSuspended::class]);

    $suspended = SuspendCustomer::run($this->officer, $this->customer, CustomerSuspensionReason::CustomerRequest);

    expect($suspended->status)->toBeInstanceOf(Suspended::class)
        ->and($suspended->suspension_reason)->toBe(CustomerSuspensionReason::CustomerRequest)
        ->and($suspended->suspended_by_id)->toBe($this->officer->id)
        ->and($suspended->canPurchase())->toBeFalse()
        ->and(app(CustomerCapacity::class)->available($suspended)->isZero())->toBeTrue()
        ->and(sms()->lastMessageTo($suspended->phone->formatE164()))->toContain('أوقف الشراء')
        ->and(AuditEntry::query()->where('event', AuditEvent::CustomerSuspended->value)->sole()->causer_id)->toBe($this->officer->id);
    Event::assertDispatched(CustomerSuspended::class, fn (CustomerSuspended $event) => $event->customer->is($this->customer));
});

it('alerts Tayser risk for a hold on the account or suspected fraud only', function (): void {
    Notification::fake();
    $tayser = TayserOrganization::factory()->create();
    $risk = staffMember(TayserRole::RiskCompliance, $tayser);
    $support = staffMember(TayserRole::Support, $tayser);

    SuspendCustomer::run($this->officer, $this->customer, CustomerSuspensionReason::FraudSuspected);
    SuspendCustomer::run($this->officer, Customer::factory()->active($this->bank)->create(), CustomerSuspensionReason::AccountClosed);

    Notification::assertSentToTimes($risk, CustomerSuspendedNotification::class, 1);
    Notification::assertNotSentTo($support, CustomerSuspendedNotification::class);
});

it('requires a note for "other" and refuses customers who are not active', function (): void {
    expect(fn () => SuspendCustomer::run($this->officer, $this->customer, CustomerSuspensionReason::Other))
        ->toThrow(fn (CustomerActionRefused $refused) => expect($refused->reason)->toBe(CustomerRefusalReason::NoteRequired))
        ->and(fn () => SuspendCustomer::run($this->officer, Customer::factory()->suspended($this->bank)->create(), CustomerSuspensionReason::AccountHold))
        ->toThrow(fn (CustomerActionRefused $refused) => expect($refused->reason)->toBe(CustomerRefusalReason::NotActive))
        ->and(SuspendCustomer::run($this->officer, $this->customer, CustomerSuspensionReason::Other, 'طلب جهة العمل')->suspension_note)->toBe('طلب جهة العمل');
});

it('refuses to suspend while a deduction is running (B3-05)', function (): void {
    app()->instance(DeductionActivity::class, new class implements DeductionActivity
    {
        public function isRunningFor(Customer $customer): bool
        {
            return true;
        }
    });

    expect(fn () => SuspendCustomer::run($this->officer, $this->customer, CustomerSuspensionReason::AccountHold))
        ->toThrow(fn (CustomerActionRefused $refused) => expect($refused->code())->toBe('deduction_running'))
        ->and($this->customer->refresh()->status)->toBeInstanceOf(Active::class);
});

it('reinstates with the available amount computed from the salary under the current policy (B3-06)', function (): void {
    $suspended = SuspendCustomer::run($this->officer, $this->customer, CustomerSuspensionReason::AccountHold);
    $this->bank->forceFill(['limit_policy' => BankLimitPolicy::FixedRatio, 'base_ratio_bps' => 4000])->save();

    $reinstated = ReinstateCustomer::run($this->officer, $suspended, 'رُفع الحجز عن الحساب');

    expect($reinstated->status)->toBeInstanceOf(Active::class)
        ->and($reinstated->suspension_reason)->toBeNull()
        ->and($reinstated->monthlyLimit()->equals(Lyd::of('960')))->toBeTrue()
        ->and(sms()->lastMessageTo($reinstated->phone->formatE164()))->toContain('960.00')
        ->and(fn () => ReinstateCustomer::run($this->officer, $reinstated, 'Already active'))
        ->toThrow(fn (CustomerActionRefused $refused) => expect($refused->reason)->toBe(CustomerRefusalReason::NotSuspended))
        ->and(fn () => ReinstateCustomer::run($this->officer, $reinstated, 'no'))
        ->toThrow(fn (CustomerActionRefused $refused) => expect($refused->reason)->toBe(CustomerRefusalReason::NoteRequired));
});

it('keeps suspension with the customer\'s own bank: never Tayser, other banks or the collection officer', function (): void {
    expect(fn () => SuspendCustomer::run(staffMember(TayserRole::RiskCompliance), $this->customer, CustomerSuspensionReason::FraudSuspected))->toThrow(AuthorizationException::class)
        ->and(fn () => SuspendCustomer::run(staffMember(BankRole::CollectionOfficer, $this->bank), $this->customer, CustomerSuspensionReason::AccountHold))->toThrow(AuthorizationException::class)
        ->and(fn () => SuspendCustomer::run(staffMember(BankRole::Manager), $this->customer, CustomerSuspensionReason::AccountHold))
        ->toThrow(fn (AuthorizationException $denied) => expect($denied->status())->toBe(404))
        ->and(fn () => ReinstateCustomer::run(staffMember(TayserRole::GeneralManager), $this->customer, 'Tayser tries'))->toThrow(AuthorizationException::class);
});
