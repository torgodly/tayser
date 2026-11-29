<?php

declare(strict_types=1);

use App\Models\Order;
use App\Models\SaleSession;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Notification;

beforeEach(function (): void {
    config(['app.demo_password' => 'demo-password-2026']);
    Notification::fake();
});

it('seeds an order in each MW-3 state for الريادة idempotently', function (): void {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    // FulfilmentDemoSeeder adds delivery orders and a handed-over pickup (with a code), and the delivered
    // orders behind CollectionDemoSeeder's plans are its own, and MerchantHomeDemoSeeder's month of history is dated
    // before today; these are the Orders seeder's.
    $statuses = Order::query()->where('fulfilment', 'pickup')->where('created_at', '>=', now()->startOfDay())->whereDoesntHave('pickupCode')->whereDoesntHave('installmentPlan')->pluck('status')->map(fn ($status): string => (string) $status)->sort()->values()->all();

    expect($statuses)->toBe([
        'accepted', 'auto_rejected', 'cancelled_by_customer', 'new', 'on_hold', 'partially_rejected', 'preparing', 'ready', 'rejected',
    ])
        ->and(Order::query()->whereNull('reference')->count())->toBe(0)
        ->and(SaleSession::query()->count())->toBe(4); // the open cart, and MerchantHomeDemoSeeder's three linked sales
});
