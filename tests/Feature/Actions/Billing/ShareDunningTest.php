<?php

declare(strict_types=1);

use App\Actions\Billing\ProposeInstallmentSellingSuspension;
use App\Actions\Billing\RecordMerchantPayment;
use App\Actions\Billing\RunShareDunning;
use App\Actions\Billing\SendInvoiceReminder;
use App\Actions\Governance\DecideApproval;
use App\Enums\Billing\BillingAlert;
use App\Enums\Billing\BillingRefusalReason;
use App\Enums\Governance\ApprovalDecision;
use App\Enums\Governance\ApprovalStatus;
use App\Enums\Identity\TayserRole;
use App\Enums\Ledger\SaleType;
use App\Exceptions\Billing\BillingRefused;
use App\Exceptions\Governance\SelfApprovalNotAllowed;
use App\Models\AuditEntry;
use App\Notifications\Billing\BillingNotification;
use App\Settings\PlatformSettings;
use App\States\Billing\Issued;
use App\States\Billing\Overdue;
use Illuminate\Support\Facades\Notification;
use Tests\Support\Billing;

beforeEach(function (): void {
    $this->billing = Billing::riyada();
    $this->billing->november();
    $this->invoice = $this->billing->issue();
    $this->ownerPhone = $this->billing->owner->phone->formatE164();
    $this->dunning = function (string $on): array {
        $this->travelTo(Billing::at($on));

        return RunShareDunning::run();
    };
    $this->suspend = function (): void {
        ($this->dunning)('2026-12-30 08:10');
        $approval = ProposeInstallmentSellingSuspension::run($this->billing->finance, $this->invoice, 'متأخرة 30 يوماً بعد التذكير');
        DecideApproval::run($this->billing->manager, $approval, ApprovalDecision::Approve);
    };
});

it('reminds the owner the day after the due date, 7 days after the month (rules.md R5.6)', function (): void {
    expect(($this->dunning)('2026-12-07 08:10'))->toBe(['overdue' => 0, 'suggested' => 0])
        ->and($this->invoice->refresh()->status)->toBeInstanceOf(Issued::class);

    expect(($this->dunning)('2026-12-08 08:10'))->toBe(['overdue' => 1, 'suggested' => 0])
        ->and($this->invoice->refresh()->status)->toBeInstanceOf(Overdue::class)
        ->and($this->invoice->reminder_count)->toBe(1)
        ->and(sms()->lastMessageTo($this->ownerPhone))->toContain('INV-TS-2026-11-0001');
});

it('is idempotent: a second run reminds nobody again', function (): void {
    ($this->dunning)('2026-12-08 08:10');

    expect(($this->dunning)('2026-12-09 08:10'))->toBe(['overdue' => 0, 'suggested' => 0])
        ->and($this->invoice->refresh()->reminder_count)->toBe(1);
});

it('suggests a suspension to finance once, 30 days after the month', function (): void {
    Notification::fake();
    ($this->dunning)('2026-12-08 08:10');

    expect(($this->dunning)('2026-12-29 08:10')['suggested'])->toBe(0)
        ->and(($this->dunning)('2026-12-30 08:10')['suggested'])->toBe(1)
        ->and(($this->dunning)('2026-12-31 08:10')['suggested'])->toBe(0)
        ->and($this->billing->merchant->refresh()->sellsOnInstallments())->toBeTrue();

    Notification::assertSentToTimes($this->billing->finance, BillingNotification::class, 1);
    Notification::assertSentTo($this->billing->finance, BillingNotification::class, fn (BillingNotification $sent): bool => $sent->alert === BillingAlert::SuspensionSuggested);
});

it('follows the dunning durations in the platform settings', function (): void {
    $settings = app(PlatformSettings::class);
    $settings->dunning_reminder_days = 10;
    $settings->dunning_suspend_days = 20;
    $settings->save();
    $this->billing->accrue(SaleType::Installment, '6,000.00', '2026-12-10 10:00');
    $december = $this->billing->issue('2026-12', '2027-01-01 00:20');

    expect($december->due_on->toDateString())->toBe('2027-01-10')
        ->and(($this->dunning)('2027-01-10 08:10')['overdue'])->toBe(1) // November's invoice only
        ->and(($this->dunning)('2027-01-11 08:10')['overdue'])->toBe(1)
        ->and($december->refresh()->status)->toBeInstanceOf(Overdue::class);
});

it('suspends installment selling only with the general manager\'s approval (GS8-04)', function (): void {
    ($this->dunning)('2026-12-08 08:10');
    ($this->dunning)('2026-12-30 08:10');
    $approval = ProposeInstallmentSellingSuspension::run($this->billing->finance, $this->invoice, 'متأخرة 30 يوماً');

    expect($this->billing->merchant->refresh()->sellsOnInstallments())->toBeTrue()
        ->and(fn () => DecideApproval::run(staffMember(TayserRole::Finance, $this->billing->tayser), $approval, ApprovalDecision::Approve))->toThrow(Billing::denied(403));
    $approval->forceFill(['status' => ApprovalStatus::Cancelled])->save();
    $own = ProposeInstallmentSellingSuspension::run($this->billing->manager, $this->invoice, 'متأخرة');

    expect(fn () => DecideApproval::run($this->billing->manager, $own, ApprovalDecision::Approve))->toThrow(SelfApprovalNotAllowed::class);

    $own->forceFill(['status' => ApprovalStatus::Cancelled])->save();
    $approval = ProposeInstallmentSellingSuspension::run($this->billing->finance, $this->invoice, 'متأخرة 30 يوماً');
    DecideApproval::run($this->billing->manager, $approval, ApprovalDecision::Approve);

    expect($this->billing->merchant->refresh()->sellsOnInstallments())->toBeFalse()
        ->and(sms()->lastMessageTo($this->ownerPhone))->not->toBeNull()
        ->and(AuditEntry::query()->where('event', 'billing.installment_selling_suspended')->count())->toBe(1);
});

it('refuses a suspension before the suspension date or while selling is already suspended', function (): void {
    ($this->dunning)('2026-12-08 08:10');

    expect(fn () => ProposeInstallmentSellingSuspension::run($this->billing->finance, $this->invoice, 'مبكر'))
        ->toThrow(fn (BillingRefused $refused) => expect($refused->reason)->toBe(BillingRefusalReason::NotOverdueEnough));

    ($this->suspend)();

    expect(fn () => ProposeInstallmentSellingSuspension::run($this->billing->finance, $this->invoice, 'مرة ثانية'))
        ->toThrow(fn (BillingRefused $refused) => expect($refused->reason)->toBe(BillingRefusalReason::AlreadySuspended));
});

it('does not suspend a store that paid while the approval waited', function (): void {
    ($this->dunning)('2026-12-08 08:10');
    ($this->dunning)('2026-12-30 08:10');
    $approval = ProposeInstallmentSellingSuspension::run($this->billing->finance, $this->invoice, 'متأخرة');
    RecordMerchantPayment::run($this->billing->finance, $this->billing->payment('9,600.00', $this->invoice, paidOn: '2026-12-30'));

    expect(fn () => DecideApproval::run($this->billing->manager, $approval, ApprovalDecision::Approve))->toThrow(BillingRefused::class)
        ->and($this->billing->merchant->refresh()->sellsOnInstallments())->toBeTrue();
});

it('lifts the suspension automatically once every overdue invoice is paid', function (): void {
    ($this->suspend)();
    $this->travelTo(Billing::at('2027-01-02 10:00'));

    RecordMerchantPayment::run($this->billing->finance, $this->billing->payment('5,000.00', $this->invoice, paidOn: '2027-01-02'));
    expect($this->billing->merchant->refresh()->sellsOnInstallments())->toBeFalse();

    RecordMerchantPayment::run($this->billing->finance, $this->billing->payment('4,600.00', $this->invoice->refresh(), paidOn: '2027-01-02', reference: 'JMH-TR-2'));
    expect($this->billing->merchant->refresh()->sellsOnInstallments())->toBeTrue()
        ->and(AuditEntry::query()->where('event', 'billing.installment_selling_restored')->count())->toBe(1)
        ->and(sms()->lastMessageTo($this->ownerPhone))->not->toBeNull();
});

it('lets finance remind the owner by hand and counts each reminder', function (): void {
    $this->travelTo(Billing::at('2026-12-05 10:00'));

    $invoice = SendInvoiceReminder::run($this->billing->finance, $this->invoice);

    expect($invoice->reminder_count)->toBe(1)
        ->and($invoice->last_reminded_at)->not->toBeNull()
        ->and(AuditEntry::query()->where('event', 'billing.invoice_reminder_sent')->count())->toBe(1);
});

it('refuses to remind for a paid invoice or by anyone but Tayser finance', function (): void {
    expect(fn () => SendInvoiceReminder::run($this->billing->owner, $this->invoice))->toThrow(Billing::denied(403))
        ->and(fn () => SendInvoiceReminder::run(staffMember(TayserRole::Content, $this->billing->tayser), $this->invoice))->toThrow(Billing::denied(403));

    $this->travelTo(Billing::at('2026-12-03 10:00'));
    RecordMerchantPayment::run($this->billing->finance, $this->billing->payment('9,600.00', $this->invoice));

    SendInvoiceReminder::run($this->billing->finance, $this->invoice->refresh());
})->throws(BillingRefused::class, 'invoice_not_open');
