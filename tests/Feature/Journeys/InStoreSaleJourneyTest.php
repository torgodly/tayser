<?php

declare(strict_types=1);

use App\Actions\Fulfilment\HandOverOrder;
use App\Actions\Fulfilment\RevealPickupCode;
use App\Actions\LimitIncrease\ApproveLimitIncrease;
use App\Actions\LimitIncrease\ConsentToLimitIncrease;
use App\Actions\LimitIncrease\RequestLimitIncrease;
use App\Actions\Orders\MarkOrderReady;
use App\Actions\Sales\ChooseSaleSessionPlan;
use App\Actions\Sales\ConfirmSaleSession;
use App\Actions\Sales\LinkSaleSessionCustomer;
use App\Actions\Sales\StartSaleSession;
use App\Contracts\Customers\CustomerCapacity;
use App\Data\LimitIncrease\LimitIncreaseSubmission;
use App\Data\Sales\SaleLine;
use App\Enums\Identity\BankRole;
use App\Enums\Identity\MerchantRole;
use App\Enums\Ledger\LedgerAccountCode as A;
use App\Enums\LimitIncrease\LimitIncreaseReason;
use App\Enums\Orders\OrderSource;
use App\Enums\Plans\PlanDuration;
use App\Enums\Sales\SaleSessionOutcome;
use App\Models\MerchantTransfer;
use App\Models\ShareAccrual;
use App\Models\TayserOrganization;
use App\States\LimitIncrease\Approved;
use App\States\Orders\OrderStatus\Accepted;
use App\States\Transfers\MerchantTransferStatus\Received;
use App\Support\Money\Lyd;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Collections;
use Tests\Support\Journeys;
use Tests\Support\Orders;

/**
 * GS4 end to end: at the counter the seller builds a cart (سامسونج A55, 12 × 375.00) for a
 * customer whose limit is 330.00; the link check is over the limit by 45.00, so the seller asks
 * the bank for 50.00 more from the sale itself, the customer consents, the bank's officer approves,
 * and the same sale then goes through: the customer picks the plan, confirms with the texted code,
 * collects the phone at the branch, and the first installment is deducted and transferred.
 */
beforeEach(function (): void {
    Notification::fake();
    Storage::fake('local');
    TayserOrganization::factory()->create();
    $this->bank = Collections::bank();
    $this->branch = Orders::branch();
    $this->seller = staffMember(MerchantRole::Seller, branch: $this->branch);
    $this->officer = staffMember(BankRole::ActivationOfficer, $this->bank);
    $this->customer = Collections::customer($this->bank, 1_000_000); // 1,000.00 × 33% = 330.00
    Collections::payableAccount($this->branch, $this->bank);
});

it('sells in store after a limit increase raised from the over-limit sale (GS4)', function (): void {
    Journeys::day('2026-10-10 11:00');
    $session = StartSaleSession::run($this->seller, $this->branch, [new SaleLine(Orders::phone($this->branch))]);
    $phone = $this->customer->phone->formatE164();

    $over = LinkSaleSessionCustomer::run($this->seller, $session, $phone);
    expect($over->outcome)->toBe(SaleSessionOutcome::OverLimit)
        ->and($over->difference?->dirham())->toBe(45_000)
        ->and($over->canRequestLimitIncrease)->toBeTrue();

    $request = RequestLimitIncrease::run($this->seller, new LimitIncreaseSubmission(
        customer: $this->customer, requestedIncrease: Lyd::of('50'), reason: LimitIncreaseReason::InstallmentAboveAvailable,
        source: $session->refresh(), shortfall: $over->difference,
    ));
    Journeys::day('2026-10-10 11:20');
    ConsentToLimitIncrease::run($this->customer, $request);
    Journeys::day('2026-10-10 12:00');
    $approved = ApproveLimitIncrease::run($this->officer, $request->refresh(), Lyd::of('50'));
    expect($approved->status)->toBeInstanceOf(Approved::class)
        ->and(app(CustomerCapacity::class)->available($this->customer->refresh())->dirham())->toBe(380_000);

    Journeys::day('2026-10-10 12:10');
    expect(LinkSaleSessionCustomer::run($this->seller, $session->refresh(), $phone)->outcome)->toBe(SaleSessionOutcome::WithinLimit);
    ChooseSaleSessionPlan::run($this->customer, $session->refresh(), PlanDuration::TwelveMonths);
    $order = ConfirmSaleSession::run($this->customer, $session->refresh(), lastSmsCode($phone));
    expect($order->source)->toBe(OrderSource::InStore)
        ->and($order->status)->toBeInstanceOf(Accepted::class); // accepted at once (MW-1.2)

    MarkOrderReady::run(staffMember(MerchantRole::BranchManager, branch: $this->branch), $order); // sellers hand over but do not answer orders
    HandOverOrder::run($this->seller, $this->branch, RevealPickupCode::run($this->customer, $order)->code, $order);
    expect(app(CustomerCapacity::class)->available($this->customer->refresh())->dirham())->toBe(5_000); // 380.00 − 375.00

    Journeys::day('2026-10-25 06:10', 'deductions:run-days');
    Journeys::day('2026-11-01 07:10', 'transfers:run-transfer-day');

    expect(MerchantTransfer::query()->sole())->status->toBeInstanceOf(Received::class)->amount->toBe(375_000)
        ->and((int) ShareAccrual::query()->sum('share_amount'))->toBe(62_500)
        ->and(Journeys::booksBalance('merchant', 'bank', 'tayser'))->toBeTrue()
        ->and(Journeys::balanceOf($this->customer, A::CustomerReceivables))->toBe(4_125_000) // 11 × 375.00 still to collect
        ->and(Journeys::accountBalance($this->bank, A::DeductionClearing))->toBe(0);
});
