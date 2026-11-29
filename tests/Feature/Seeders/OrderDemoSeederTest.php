<?php

declare(strict_types=1);

use App\Models\Merchant;
use App\Models\Order;
use App\Models\SaleSession;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Notification;

beforeEach(function (): void {
    config(['app.demo_password' => 'demo-password-2026']);
    Notification::fake();
});

it('seeds the MW-3 orders examples in every state for الريادة idempotently', function (): void {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    $riyada = Merchant::query()->where('trade_name', 'الريادة للإلكترونيات')->sole();
    $statuses = Order::query()->whereBelongsTo($riyada)->pluck('status')->map(fn ($status): string => (string) $status)->unique();

    expect($statuses->intersect(['new', 'accepted', 'preparing', 'ready', 'partially_rejected', 'rejected', 'auto_rejected', 'cancelled_by_customer', 'on_hold'])->count())->toBe(9)
        ->and(Order::query()->whereBelongsTo($riyada)->whereNotNull('hold_reason')->pluck('hold_reason')->map->value->sort()->values()->all())->toBe(['bank_unreachable', 'capacity_changed'])
        // the washer's deadline ends within two hours (MW-3.0 «مهلة تقترب»), and one order is part of a two-store checkout
        ->and(Order::query()->whereBelongsTo($riyada)->where('status', 'new')->where('respond_by', '<=', now()->addHours(2))->count())->toBe(1)
        ->and(Order::query()->whereNotNull('checkout_id')->whereHas('checkout', fn ($checkout) => $checkout->has('orders', 2))->count())->toBe(2)
        ->and(Order::query()->whereNull('reference')->count())->toBe(0)
        ->and(SaleSession::query()->count())->toBe(4); // the open cart, and MerchantHomeDemoSeeder's three linked sales
});
