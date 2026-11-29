<?php

declare(strict_types=1);

use App\Actions\Billing\IssueTayserInvoice;
use App\Actions\Billing\ReportMerchantPayment;
use App\Actions\Billing\VerifyMerchantPayment;
use App\Actions\Deductions\RunDeductionDays;
use App\Actions\Fulfilment\HandOverOrder;
use App\Actions\Transfers\ConfirmAccountChangeCode;
use App\Actions\Transfers\ExecuteMerchantTransfer;
use App\Actions\Transfers\PrepareMerchantTransfers;
use App\Actions\Transfers\RequestAccountChange;
use App\Data\Transfers\TransferAccountDetails;
use App\Enums\Identity\MerchantRole;
use App\Enums\Ledger\SaleType;
use App\Enums\Orders\FulfilmentMethod;
use App\Exceptions\Deductions\CollectionRefused;
use App\Models\AccountChangeRequest;
use App\Models\InstallmentPlan;
use App\Models\Merchant;
use App\Models\MerchantPaymentAllocation;
use App\Models\TayserInvoice;
use App\States\Orders\OrderStatus\Delivered;
use App\States\Transfers\MerchantTransferStatus\Received;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;
use Tests\Support\Billing;
use Tests\Support\Collections;
use Tests\Support\Concurrency;
use Tests\Support\Fulfilment;
use Tests\Support\Onboarding;
use Tests\Support\Orders;

/**
 * Wave 3 review races (M4, L4) on PostgreSQL: two handovers of one order, a payment verified while
 * the next invoice is issued, and a transfer executed while the owner confirms an account change.
 */
beforeEach(function (): void {
    Notification::fake();
});

it('hands an order over once when two staff enter its code at the same time', function (): void {
    $branch = Orders::branch();
    $manager = staffMember(MerchantRole::BranchManager, branch: $branch);
    $seller = staffMember(MerchantRole::Seller, branch: $branch);
    $order = Fulfilment::readyOrder($manager, $branch, Collections::customer(Collections::bank()), fulfilment: FulfilmentMethod::Pickup);
    $code = Fulfilment::code($order);

    $outcomes = Concurrency::race([
        fn () => HandOverOrder::run($manager, $branch, $code, $order),
        fn () => HandOverOrder::run($seller, $branch, $code, $order),
    ]);

    expect(Concurrency::deadlocks($outcomes))->toBe(0)
        ->and(collect($outcomes)->filter(fn (string $outcome): bool => $outcome === Concurrency::OK))->toHaveCount(1)
        ->and(collect($outcomes)->reject(fn (string $outcome): bool => $outcome === Concurrency::OK)->first())->toMatch('/code_invalid|not_handoverable/')
        ->and($order->refresh()->status)->toBeInstanceOf(Delivered::class)
        ->and(InstallmentPlan::query()->count())->toBe(1);
});

it('verifies a payment while the next invoice is issued, without a deadlock or a double allocation', function (): void {
    $billing = Billing::riyada();
    $billing->november();
    $november = $billing->issue();
    $this->travelTo(Billing::at('2026-12-03 10:00'));
    $payment = ReportMerchantPayment::run($billing->owner, $billing->payment('9,600.00', $november));
    $billing->accrue(SaleType::Cash, '3,960.00', '2026-12-10 12:00');
    $this->travelTo(Billing::at('2027-01-01 00:20'));

    $outcomes = Concurrency::race([
        fn () => VerifyMerchantPayment::run($billing->finance, $payment),
        fn () => IssueTayserInvoice::run($billing->merchant, Billing::at('2026-12-01')),
    ]);

    $december = TayserInvoice::query()->whereDate('period_start', '2026-12-01')->sole();
    expect($outcomes)->toBe([Concurrency::OK, Concurrency::OK])
        ->and($november->refresh()->isPaid())->toBeTrue()
        ->and((int) MerchantPaymentAllocation::query()->sum('amount'))->toBe(9_600_000)
        ->and($december->paid_amount)->toBe(0)
        ->and($december->total_amount)->toBe(360_000);
});

it('pauses or pays a transfer, never both, when the owner confirms an account change meanwhile (L4)', function (): void {
    $branch = Orders::branch(Merchant::factory()->create(['trade_name' => 'الريادة للإلكترونيات', 'legal_name' => Onboarding::LEGAL_NAME]));
    $owner = staffMember(MerchantRole::Owner, $branch->merchant);
    $bank = Collections::bank();
    Collections::payableAccount($branch, $bank);
    $this->travelTo(Collections::at('2026-10-10 12:00'));
    Collections::plan(Collections::customer($bank), $branch, Orders::headphones($branch));
    $this->travelTo(Collections::at('2026-10-25 06:10'));
    RunDeductionDays::run();
    $this->travelTo(Collections::at('2026-11-01 07:00'));
    $transfer = PrepareMerchantTransfers::run($bank, CarbonImmutable::create(2026, 10, 1))->sole();
    $request = RequestAccountChange::run($owner, $branch->merchant, new TransferAccountDetails($bank, Onboarding::iban('77'), Onboarding::LEGAL_NAME));
    $code = lastSmsCode($owner->phone->formatE164());

    $outcomes = Concurrency::race([
        fn () => ExecuteMerchantTransfer::run(null, $transfer),
        fn () => ConfirmAccountChangeCode::run($owner, $request, $code),
    ]);

    $transfer->refresh();
    $confirmed = AccountChangeRequest::query()->findOrFail($request->id);
    expect(Concurrency::deadlocks($outcomes))->toBe(0)
        ->and($outcomes[1])->toBe(Concurrency::OK)
        ->and($transfer->status instanceof Received || $outcomes[0] !== Concurrency::OK)->toBeTrue()
        ->and(! $transfer->status instanceof Received || $transfer->payment_attempted_at?->lessThanOrEqualTo($confirmed->owner_confirmed_at))->toBeTrue()
        ->and(fn () => ExecuteMerchantTransfer::run(null, $transfer))->toThrow(CollectionRefused::class); // paid already, or paused by the change
});
