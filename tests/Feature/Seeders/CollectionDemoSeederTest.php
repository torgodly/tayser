<?php

declare(strict_types=1);

use App\Actions\Plans\FindCollectionMonth;
use App\Actions\Plans\ListMerchantInstallments;
use App\Data\Plans\InstallmentListFilter;
use App\Enums\Ledger\SaleType;
use App\Models\BranchStock;
use App\Models\Installment;
use App\Models\InstallmentPlan;
use App\Models\Merchant;
use App\Models\MerchantTransfer;
use App\Models\Order;
use App\Models\ShareAccrual;
use App\Models\User;
use App\States\Plans\InstallmentStatus\MovedToEnd;
use App\States\Plans\InstallmentStatus\Retrying;
use App\States\Transfers\MerchantTransferStatus\Received;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Notification;

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-11-29 10:00', 'Africa/Tripoli')); // the demo is anchored to Figma's dates (October–November 2026)
    config(['app.demo_password' => 'demo-password-2026']);
    Notification::fake();
});

it('seeds الريادة\'s plans through real sales, paid September and October of 46,800.00 each and a November with failures, idempotently', function (): void {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    $riyada = Merchant::query()->where('trade_name', 'الريادة للإلكترونيات')->sole();
    $transfers = MerchantTransfer::query()->whereBelongsTo($riyada)->orderBy('id')->get();
    $november = Installment::query()->ofMerchant($riyada)->whereDate('due_month', '2026-11-01');
    $plans = InstallmentPlan::query()->whereBelongsTo($riyada)->whereHas('customer', fn ($customer) => $customer->where('phone', 'like', '+21892556%'));
    $iphoneStock = BranchStock::query()->whereHas('variant.product', fn ($product) => $product->where('sku', 'IP15-128'))
        ->whereHas('branch', fn ($branch) => $branch->where('name', 'فرع قرجي'))->sole();

    expect($plans->count())->toBe(40)
        ->and(Order::query()->whereHas('installmentPlan', fn ($plan) => $plan->whereIn('id', (clone $plans)->select('id')))->whereNull('accepted_at')->count())->toBe(0)
        ->and($iphoneStock->quantity)->toBe(0) // the 40 units received were sold
        ->and($transfers)->toHaveCount(2)
        ->and($transfers->every(fn (MerchantTransfer $transfer): bool => $transfer->status instanceof Received && $transfer->amount === 46_800_000))->toBeTrue()
        ->and($transfers->pluck('bank_reference')->all())->toBe(['JMH-ST-20417', 'JMH-ST-20931'])
        ->and((int) ShareAccrual::query()->whereBelongsTo($riyada)->where('sale_type', SaleType::Installment)->whereDate('accrued_on', '2026-10-01')->sum('share_amount'))->toBe(7_800_000)
        ->and((int) ShareAccrual::query()->whereBelongsTo($riyada)->where('sale_type', SaleType::Installment)->whereDate('accrued_on', '2026-11-01')->sum('share_amount'))->toBe(7_800_000)
        ->and(ShareAccrual::query()->where('source_type', 'installment')->count())->toBe(80)
        ->and((clone $november)->whereState('status', MovedToEnd::class)->count())->toBe(2)
        ->and((clone $november)->whereState('status', Retrying::class)->count())->toBe(0)
        ->and((clone $november)->where('deduction_method', 'branch')->count())->toBe(1)
        // 44,460.00 of the iPhones' (two moved to the end of their plans) plus the seven plans handed over in early November (7,980.00): 54,780.00 due in all.
        ->and((int) (clone $november)->whereIn('status', ['deducted', 'transferred'])->sum('amount'))->toBe(52_440_000)
        ->and((int) (clone $november)->sum('amount'))->toBe(54_780_000)
        ->and(Installment::query()->where('created_at', '>', now())->exists())->toBeFalse()
        ->and(MerchantTransfer::query()->where('updated_at', '>', now())->exists())->toBeFalse();
});

it('gives «الأقساط» Figma\'s November: a retry collected, two installments moved to the end, one customer who moved his salary', function (): void {
    $this->seed(DatabaseSeeder::class);
    $owner = User::query()->where('phone', '+218941000001')->sole();
    $merchant = Merchant::query()->where('trade_name', 'الريادة للإلكترونيات')->sole();
    $month = FindCollectionMonth::run($merchant);

    $page = ListMerchantInstallments::run($owner, $merchant, new InstallmentListFilter($month, perPage: 3));
    $rows = collect($page->items->items());

    expect($month->format('Y-m'))->toBe('2026-11')
        ->and($page->summary['expected'])->toBe(['count' => 47, 'amount' => 54_780_000])
        ->and($page->summary['moved_to_end']['count'])->toBe(2)
        ->and($rows->pluck('customer')->all())->toBe(['نوري ح.', 'عادل ك.', 'سالم و.'])
        ->and($rows->pluck('status')->all())->toBe(['moved_to_end', 'moved_to_end', 'deducted'])
        ->and($rows->pluck('salary_moved')->all())->toBe([false, true, false])
        ->and($rows[2]['deducted_at'])->toStartWith('2026-11-28');
});
