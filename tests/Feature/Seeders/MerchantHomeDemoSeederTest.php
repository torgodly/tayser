<?php

declare(strict_types=1);

use App\Actions\Sales\LinkSaleSessionCustomer;
use App\Actions\Sales\StartSaleSession;
use App\Data\Sales\SaleLine;
use App\Enums\Identity\MerchantRole;
use App\Enums\Sales\SaleSessionOutcome;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\MerchantHomeDemoSeeder;
use Illuminate\Support\Facades\Notification;

beforeEach(function (): void {
    config(['app.demo_password' => 'demo-password-2026']);
    Notification::fake();
});

it('seeds a month of home history and a customer near their limit, idempotently', function (): void {
    $this->seed(DatabaseSeeder::class);
    $orders = Order::query()->count();
    $this->seed(MerchantHomeDemoSeeder::class);

    $days = Order::query()->where('created_at', '<', now()->startOfDay())->where('created_at', '>=', now()->subDays(31))
        ->pluck('created_at')->map(fn ($at): string => $at->toDateString())->unique();

    expect(Order::query()->count())->toBe($orders)
        ->and($days->count())->toBeGreaterThan(15)
        ->and(Customer::query()->where('phone', MerchantHomeDemoSeeder::NEAR_LIMIT_PHONE)->exists())->toBeTrue();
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
