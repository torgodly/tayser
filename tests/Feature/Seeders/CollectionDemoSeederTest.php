<?php

declare(strict_types=1);

use App\Enums\Ledger\SaleType;
use App\Models\BranchStock;
use App\Models\Installment;
use App\Models\InstallmentPlan;
use App\Models\Merchant;
use App\Models\MerchantTransfer;
use App\Models\Order;
use App\Models\ShareAccrual;
use App\States\Plans\InstallmentStatus\MovedToEnd;
use App\States\Plans\InstallmentStatus\Retrying;
use App\States\Transfers\MerchantTransferStatus\Received;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Notification;

beforeEach(function (): void {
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
        ->and((clone $november)->whereState('status', MovedToEnd::class)->count())->toBe(1)
        ->and((clone $november)->whereState('status', Retrying::class)->count())->toBe(0)
        ->and((clone $november)->where('deduction_method', 'branch')->count())->toBe(1)
        // 45,630.00 of the iPhones' plus the seven plans handed over in early November (7,980.00): 54,780.00 due in all.
        ->and((int) (clone $november)->whereIn('status', ['deducted', 'transferred'])->sum('amount'))->toBe(53_610_000)
        ->and((int) (clone $november)->sum('amount'))->toBe(54_780_000)
        ->and(Installment::query()->where('created_at', '>', now())->exists())->toBeFalse()
        ->and(MerchantTransfer::query()->where('updated_at', '>', now())->exists())->toBeFalse();
});
