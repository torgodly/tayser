<?php

declare(strict_types=1);

use App\Actions\Dashboard\SummarizeHomeInstallments;
use App\Actions\Orders\SummarizeMerchantSales;
use App\Actions\Sales\LinkSaleSessionCustomer;
use App\Actions\Sales\StartSaleSession;
use App\Data\Sales\SaleLine;
use App\Enums\Identity\MerchantRole;
use App\Enums\Sales\SaleSessionOutcome;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\States\Orders\OrderStatus\NewOrder;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\MerchantHomeDemoPlan;
use Database\Seeders\MerchantHomeDemoSeeder;
use Illuminate\Support\Facades\Notification;

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-11-29 10:00', 'Africa/Tripoli')); // the demo is anchored to Figma's dates (October–November 2026)
    config(['app.demo_password' => 'demo-password-2026']);
    Notification::fake();
});

it('seeds the home history and a customer near their limit, idempotently', function (): void {
    $this->seed(DatabaseSeeder::class);
    $orders = Order::query()->count();
    $this->seed(MerchantHomeDemoSeeder::class);

    $days = Order::query()->where('created_at', '<', now()->startOfDay())->where('created_at', '>=', now()->subDays(31))
        ->pluck('created_at')->map(fn ($at): string => $at->toDateString())->unique();

    expect(Order::query()->count())->toBe($orders)
        ->and($days->count())->toBeGreaterThan(15)
        ->and(Customer::query()->where('phone', MerchantHomeDemoSeeder::NEAR_LIMIT_PHONE)->exists())->toBeTrue();
});

it('gives the merchant home Figma\'s shape: 12 months of sales, this month\'s best sellers, today\'s orders and installments', function (): void {
    $this->seed(DatabaseSeeder::class);
    $owner = User::query()->where('phone', '+218941000001')->sole();
    $merchant = Merchant::query()->where('trade_name', 'الريادة للإلكترونيات')->sole();
    $sales = SummarizeMerchantSales::run($owner, $merchant);
    $today = now('Africa/Tripoli')->startOfDay()->utc();
    $perDay = Order::query()->whereBelongsTo($merchant)->where('created_at', '>=', $today->copy()->subDays(29))->where('created_at', '<', $today)
        ->pluck('created_at')->countBy(fn ($at): string => $at->setTimezone('Africa/Tripoli')->toDateString());

    // Each month within 0.1% of Figma's bars (whole products make the exact amounts out of reach).
    expect(array_map(fn (array $month, int $target): float => abs($month['amount'] - $target) / $target, $sales['months'], MerchantHomeDemoPlan::MONTH_TARGETS))->each->toBeLessThan(0.001)
        ->and(abs($sales['months'][11]['amount'] - 412_300_000))->toBeLessThan(500_000)
        ->and($sales['top_products'])->toBe([
            ['name' => 'سامسونج Galaxy A55', 'quantity' => 38], ['name' => 'غسالة LG 9 كيلو', 'quantity' => 21], ['name' => 'لابتوب Lenovo IdeaPad 3', 'quantity' => 14],
        ])
        ->and($sales['other_quantity'])->toBe(85)
        ->and(Order::query()->whereBelongsTo($merchant)->where('created_at', '>=', $today)->count())->toBe(7)
        ->and(Order::query()->whereBelongsTo($merchant)->whereState('status', NewOrder::class)->count())->toBe(4)
        ->and($perDay->count())->toBe(29)
        ->and($perDay->every(fn (int $orders): bool => $orders >= 3))->toBeTrue()
        ->and(SummarizeHomeInstallments::run($owner, $merchant)['expected']['amount'])->toBe(54_780_000);
});

it('makes «فوق متاح الزبون» reachable: a Galaxy A55 is over the near-limit customer, a charger is within', function (): void {
    $this->seed(DatabaseSeeder::class);
    $branch = Branch::query()->where('name', 'فرع قرجي')->firstOrFail();
    $seller = User::query()->where('branch_id', $branch->id)->holdingStaffRole([MerchantRole::Seller])->firstOrFail();
    $variant = fn (string $name) => Product::query()->where('merchant_id', $branch->merchant_id)->where('name', $name)->firstOrFail()->variants()->firstOrFail();
    $phone = '0'.substr(MerchantHomeDemoSeeder::NEAR_LIMIT_PHONE, 4);

    $phoneSale = StartSaleSession::run($seller, $branch, [new SaleLine($variant('سامسونج Galaxy A55'))]);
    $chargerSale = StartSaleSession::run($seller, $branch, [new SaleLine($variant('شاحن أنكر 30 واط'))]);

    expect(LinkSaleSessionCustomer::run($seller, $phoneSale, $phone)->outcome)->toBe(SaleSessionOutcome::OverLimit)
        ->and(LinkSaleSessionCustomer::run($seller, $chargerSale, $phone)->outcome)->toBe(SaleSessionOutcome::WithinLimit);
});
