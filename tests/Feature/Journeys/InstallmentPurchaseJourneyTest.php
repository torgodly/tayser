<?php

declare(strict_types=1);

use App\Actions\Billing\BuildMerchantProfitAndLoss;
use App\Actions\Fulfilment\HandOverOrder;
use App\Actions\Fulfilment\RevealPickupCode;
use App\Actions\Orders\AcceptOrder;
use App\Actions\Orders\MarkOrderReady;
use App\Actions\TayserShare\BuildMerchantShareStatement;
use App\Contracts\Customers\CustomerCapacity;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\TayserRole;
use App\Enums\Ledger\LedgerAccountCode as A;
use App\Enums\Plans\PlanDuration;
use App\Models\Installment;
use App\Models\MerchantPayment;
use App\Models\MerchantTransfer;
use App\Models\ShareAccrual;
use App\Models\TayserInvoice;
use App\Models\TayserOrganization;
use App\States\Billing\Paid;
use App\States\Billing\Verified;
use App\States\Plans\InstallmentPlanStatus\Completed;
use App\States\Plans\InstallmentStatus\MovedToEnd;
use App\States\Plans\InstallmentStatus\Transferred;
use App\States\Transfers\MerchantTransferStatus\Received;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Collections;
use Tests\Support\Journeys;
use Tests\Support\Orders;

/**
 * GS3, GS5, GS6, GS7, GS8 and GS14 end to end, through actions and scheduled jobs only: an in-app
 * installment purchase (4,500.00 over 6 × 750.00), accepted, handed over with the pickup code, its
 * plan deducted monthly at an API bank with November failing twice and moved to the end, each month
 * transferred to the store, its share invoiced and paid, until the plan completes and the customer's
 * capacity is restored. Every book balances and every intermediate account is cleared.
 */
beforeEach(function (): void {
    Notification::fake();
    Storage::fake('local');
    $this->tayser = TayserOrganization::factory()->create();
    $this->bank = Collections::bank();
    $this->branch = Orders::branch();
    $this->owner = staffMember(MerchantRole::Owner, $this->branch->merchant);
    $this->finance = staffMember(TayserRole::Finance, $this->tayser);
    $this->phone = Orders::phone($this->branch);
    $this->customer = Collections::customer($this->bank); // 2,400.00 salary: 792.00 a month
    Collections::payableAccount($this->branch, $this->bank);
});

it('buys, delivers, collects six installments with one moved to the end, transfers, invoices, pays and completes', function (): void {
    Journeys::day('2026-10-08 10:00');
    $checkout = Orders::checkout($this->customer, Orders::cart([[$this->phone, $this->branch]], plans: [$this->branch->merchant_id => PlanDuration::SixMonths]));
    $order = $checkout->orders()->sole();
    expect(app(CustomerCapacity::class)->available($this->customer->refresh())->dirham())->toBe(42_000); // held at confirmation (GS3)

    Journeys::day('2026-10-09 09:00'); // within the branch's 24 hours
    MarkOrderReady::run($this->owner, AcceptOrder::run($this->owner, $order)); // GS5
    Journeys::day('2026-10-10 12:00');
    HandOverOrder::run($this->owner, $this->branch, RevealPickupCode::run($this->customer, $order)->code, $order); // GS6
    $plan = $order->refresh()->installmentPlan()->sole();
    expect($plan->installments()->count())->toBe(6)
        ->and(app(CustomerCapacity::class)->available($this->customer->refresh())->dirham())->toBe(42_000); // the hold became the plan, not counted twice

    $month = CarbonImmutable::create(2026, 10, 1, 0, 0, 0, 'Africa/Tripoli');

    while ($month->lessThanOrEqualTo(CarbonImmutable::create(2027, 6, 1, 0, 0, 0, 'Africa/Tripoli'))) {
        $day = fn (int $day, string $time): string => $month->setDay($day)->format('Y-m-d')." {$time}";
        Journeys::day($day(1, '00:20'), 'billing:issue-invoices'); // GS8
        Journeys::day($day(1, '07:10'), 'transfers:run-transfer-day');
        Journeys::day($day(3, '10:00'));
        Journeys::payOpenInvoices($this->finance, $this->branch->merchant, $month->setDay(3)->toDateString(), $month->month % 2 === 0 ? $this->owner : null);

        if ($month->format('Y-m') === '2026-11') {
            Collections::api()->failNext(Collections::installment($plan, 2)->reference); // GS7: the 25th fails
        }

        Journeys::day($day(25, '06:10'), 'deductions:run-days');

        if ($month->format('Y-m') === '2026-11') {
            Collections::api()->failNext(Collections::installment($plan, 2)->reference); // and the 28th
        }

        Journeys::day($day(28, '06:10'), 'deductions:run-days');
        $month = $month->addMonthNoOverflow();
    }

    $installments = $plan->installments()->orderBy('sequence')->get();
    $invoices = TayserInvoice::query()->whereBelongsTo($this->branch->merchant)->billed()->get();
    $statement = BuildMerchantShareStatement::run($this->finance, $this->branch->merchant, CarbonImmutable::parse('2027-05-01', 'Africa/Tripoli'), CarbonImmutable::parse('2027-06-10', 'Africa/Tripoli'));
    $profit = BuildMerchantProfitAndLoss::run($this->owner, $this->branch->merchant, CarbonImmutable::parse('2026-10-01', 'Africa/Tripoli'), CarbonImmutable::parse('2027-05-31', 'Africa/Tripoli'));

    // GS14: the plan completes with the November month moved to April, and the capacity is back.
    expect($plan->refresh()->status)->toBeInstanceOf(Completed::class)
        ->and($installments)->toHaveCount(7)
        ->and($installments->filter(fn (Installment $i): bool => $i->status instanceof MovedToEnd)->pluck('sequence')->all())->toBe([2])
        ->and($installments->filter(fn (Installment $i): bool => $i->status instanceof Transferred)->count())->toBe(6)
        ->and($installments->last()?->due_month->format('Y-m'))->toBe('2027-04')
        ->and(app(CustomerCapacity::class)->available($this->customer->refresh())->dirham())->toBe(792_000)
        // Transfers, share and invoices.
        ->and((int) MerchantTransfer::query()->whereState('status', Received::class)->sum('amount'))->toBe(4_500_000)
        ->and((int) ShareAccrual::query()->where('source_type', 'installment')->sum('share_amount'))->toBe(750_000)
        ->and($invoices)->toHaveCount(6)
        ->and($invoices->every(fn (TayserInvoice $invoice): bool => $invoice->status instanceof Paid))->toBeTrue()
        ->and((int) $invoices->sum('total_amount'))->toBe(750_000)
        ->and(MerchantPayment::query()->whereState('status', Verified::class)->count())->toBe(6)
        ->and(MerchantPayment::query()->whereNotNull('submitted_by_id')->count())->toBeGreaterThan(0) // reported by the owner, verified by finance
        ->and($statement->due()->dirham())->toBe(125_000)
        ->and($statement->totalOutstanding()->isZero())->toBeTrue()
        // The store's profit and loss traces the collected installments to the phone's category.
        ->and($profit->revenue()->dirham())->toBe(4_500_000)
        ->and(collect($profit->lines)->every(fn ($line): bool => $line->category?->is($this->phone->product->category) ?? false))->toBeTrue()
        // The three books balance, and every intermediate account is cleared.
        ->and(Journeys::booksBalance('merchant', 'bank', 'tayser'))->toBeTrue()
        ->and(Journeys::balanceOf($this->customer, A::CustomerReceivables, A::OverdueCustomerReceivables))->toBe(0)
        ->and(Journeys::accountBalance($this->bank, A::InstallmentsInArrears))->toBe(0)
        ->and(Journeys::accountBalance($this->bank, A::DeductionClearing))->toBe(0)
        ->and(Journeys::accountBalance($this->branch->merchant, A::ReceivableFromBank))->toBe(0)
        ->and(Journeys::accountBalance($this->branch->merchant, A::AccruedTayserShare))->toBe(0)
        ->and(Journeys::accountBalance($this->branch->merchant, A::TayserSharePayable))->toBe(0)
        ->and(Journeys::accountBalance($this->tayser, A::UnbilledShareReceivable))->toBe(0)
        ->and(Journeys::accountBalance($this->tayser, A::ReceivableFromMerchants))->toBe(0)
        ->and(Journeys::accountBalance($this->branch->merchant, A::InstallmentSales))->toBe(-4_500_000);
});
