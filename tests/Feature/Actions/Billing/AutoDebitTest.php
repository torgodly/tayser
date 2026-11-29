<?php

declare(strict_types=1);

use App\Actions\Billing\CollectAutoDebits;
use App\Actions\Billing\EnableAutoDebit;
use App\Actions\Billing\RecordMerchantPayment;
use App\Actions\Billing\RequestAutoDebitCode;
use App\Actions\Billing\StopAutoDebit;
use App\Contracts\Billing\AutoDebitGateway;
use App\Enums\Billing\AutoDebitMandateStatus;
use App\Enums\Billing\BillingRefusalReason;
use App\Enums\Billing\PaymentMethod;
use App\Enums\Identity\MerchantRole;
use App\Exceptions\Billing\BillingRefused;
use App\Exceptions\Identity\OtpInvalid;
use App\Models\AutoDebitMandate;
use App\Models\Branch;
use App\Models\Merchant;
use App\Models\MerchantPayment;
use App\Models\TransferAccount;
use App\Support\Billing\FakeAutoDebitGateway;
use Tests\Support\Billing;

beforeEach(function (): void {
    $this->billing = Billing::riyada();
    $this->account = TransferAccount::factory()->usable()->for($this->billing->merchant)->create();
    $this->ownerPhone = $this->billing->owner->phone->formatE164();
    $this->enable = function (): AutoDebitMandate {
        RequestAutoDebitCode::run($this->billing->owner, $this->billing->merchant);

        return EnableAutoDebit::run($this->billing->owner, $this->billing->merchant, lastSmsCode($this->ownerPhone));
    };
    $this->collect = function (string $on): int {
        $this->travelTo(Billing::at($on));

        return CollectAutoDebits::run();
    };
});

it('turns on the auto-debit with the owner\'s code, at the bank of the transfer account (MW-7.2)', function (): void {
    $this->travelTo(Billing::at('2026-11-20 10:00'));

    $mandate = ($this->enable)();

    expect($mandate->status)->toBe(AutoDebitMandateStatus::Active)
        ->and($mandate->bank_id)->toBe($this->account->bank_id)
        ->and($mandate->enabledBy->is($this->billing->owner))->toBeTrue()
        ->and(sms()->lastMessageTo($this->ownerPhone))->toContain('2026-11-25');
});

it('refuses a wrong code', function (): void {
    RequestAutoDebitCode::run($this->billing->owner, $this->billing->merchant);

    expect(fn () => EnableAutoDebit::run($this->billing->owner, $this->billing->merchant, '000000'))->toThrow(OtpInvalid::class)
        ->and(AutoDebitMandate::query()->count())->toBe(0);
});

it('needs a confirmed transfer account and no active mandate', function (): void {
    ($this->enable)();

    expect(fn () => RequestAutoDebitCode::run($this->billing->owner, $this->billing->merchant))
        ->toThrow(fn (BillingRefused $refused) => expect($refused->reason)->toBe(BillingRefusalReason::AutoDebitAlreadyActive));

    $other = Billing::riyada();
    expect(fn () => RequestAutoDebitCode::run($other->owner, $other->merchant))
        ->toThrow(fn (BillingRefused $refused) => expect($refused->reason)->toBe(BillingRefusalReason::NoTransferAccount));
});

it('debits the invoice 5 days after it reached the owner, once', function (): void {
    ($this->enable)();
    $this->billing->november();
    $invoice = $this->billing->issue();

    expect(($this->collect)('2026-12-05 09:10'))->toBe(0)
        ->and(($this->collect)('2026-12-06 09:10'))->toBe(1)
        ->and(($this->collect)('2026-12-07 09:10'))->toBe(0);

    $payment = MerchantPayment::query()->sole();
    $gateway = app(AutoDebitGateway::class);

    expect($payment->method)->toBe(PaymentMethod::AutoDebit)
        ->and($payment->reference)->toBe('AD-INV-TS-2026-11-0001')
        ->and($payment->isApplied())->toBeTrue()
        ->and($invoice->refresh()->isPaid())->toBeTrue()
        ->and($gateway)->toBeInstanceOf(FakeAutoDebitGateway::class)
        ->and($gateway->instructions())->toHaveCount(1)
        ->and($gateway->instructions()[0]->amount->format())->toBe('9,600.00 د.ل');
});

it('debits only what is still due', function (): void {
    ($this->enable)();
    $this->billing->november();
    $invoice = $this->billing->issue();
    $this->travelTo(Billing::at('2026-12-03 10:00'));
    RecordMerchantPayment::run($this->billing->finance, $this->billing->payment('6,000.00', $invoice));

    ($this->collect)('2026-12-06 09:10');

    expect(MerchantPayment::query()->where('method', PaymentMethod::AutoDebit)->sole()->amount()->format())->toBe('3,600.00 د.ل');
});

it('tells the owner when the bank declines, and does not try again', function (): void {
    app(AutoDebitGateway::class)->declineWith('insufficient_transfer');
    ($this->enable)();
    $this->billing->november();
    $invoice = $this->billing->issue();

    expect(($this->collect)('2026-12-06 09:10'))->toBe(0)
        ->and(($this->collect)('2026-12-07 09:10'))->toBe(0)
        ->and(MerchantPayment::query()->count())->toBe(0)
        ->and($invoice->refresh()->auto_debit_attempted_at)->not->toBeNull()
        ->and(sms()->lastMessageTo($this->ownerPhone))->toContain('INV-TS-2026-11-0001');
});

it('schedules invoices already open when the owner turns it on', function (): void {
    $this->billing->november();
    $invoice = $this->billing->issue();
    $this->travelTo(Billing::at('2026-12-03 10:00'));

    ($this->enable)();

    expect($invoice->refresh()->auto_debit_on->toDateString())->toBe('2026-12-08');
});

it('stops the auto-debit and cancels debits not yet made', function (): void {
    ($this->enable)();
    $this->billing->november();
    $invoice = $this->billing->issue();

    $mandate = StopAutoDebit::run($this->billing->owner, $this->billing->merchant);

    expect($mandate->status)->toBe(AutoDebitMandateStatus::Stopped)
        ->and($mandate->stoppedBy->is($this->billing->owner))->toBeTrue()
        ->and($invoice->refresh()->auto_debit_on)->toBeNull()
        ->and(($this->collect)('2026-12-06 09:10'))->toBe(0)
        ->and(fn () => StopAutoDebit::run($this->billing->owner, $this->billing->merchant))
        ->toThrow(fn (BillingRefused $refused) => expect($refused->reason)->toBe(BillingRefusalReason::AutoDebitNotActive));
});

it('lets only the owner manage the auto-debit', function (Closure $actor, int $status): void {
    expect(fn () => RequestAutoDebitCode::run($actor->call($this), $this->billing->merchant))->toThrow(Billing::denied($status))
        ->and(fn () => StopAutoDebit::run($actor->call($this), $this->billing->merchant))->toThrow(Billing::denied($status));
})->with([
    'a branch manager' => [fn () => staffMember(MerchantRole::BranchManager, branch: Branch::factory()->for($this->billing->merchant)->create()), 403],
    'Tayser finance' => [fn () => $this->billing->finance, 403],
    'another store\'s owner' => [fn () => staffMember(MerchantRole::Owner, Merchant::factory()->create()), 404],
]);
