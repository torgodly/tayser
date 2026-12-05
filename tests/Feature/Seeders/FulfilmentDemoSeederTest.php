<?php

declare(strict_types=1);

use App\Enums\Fulfilment\CashCollectionStatus;
use App\Enums\Fulfilment\DriverStatus;
use App\Enums\Governance\CashPurchaseMode;
use App\Models\CashCollection;
use App\Models\Delivery;
use App\Models\Driver;
use App\Models\Merchant;
use App\Models\OrderRating;
use App\Settings\PlatformSettings;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Notification;

beforeEach(function (): void {
    config(['app.demo_password' => 'demo-password-2026']);
    Notification::fake();
});

it('seeds drivers, a delivery in each state, Figma\'s board rows, cash with drivers and a cash shortage for الريادة, idempotently', function (): void {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    // BillingDemoSeeder's October and September cash sales are pickups paid at the branch; these are the deliveries'.
    // ReplacementDemoSeeder's delivered TV (EX-2039) is the replacement story's, not one of these.
    $statuses = Delivery::query()->whereDoesntHave('order.replacementRequests')->pluck('status')->map(fn ($status): string => (string) $status)->sort()->values()->all();
    $riyada = Merchant::query()->where('trade_name', 'الريادة للإلكترونيات')->sole();

    expect(Driver::query()->count())->toBe(4)
        ->and(Driver::query()->where('status', DriverStatus::Suspended)->value('name'))->toBe('حمزة الفيتوري')
        ->and($statuses)->toBe(['assigned', 'delivered', 'delivered', 'delivered', 'failed', 'returned', 'with_driver', 'with_driver'])
        ->and(CashCollection::query()->whereHas('order', fn ($order) => $order->where('fulfilment', 'delivery'))->pluck('status')->map->value->sort()->values()->all())->toBe([CashCollectionStatus::AwaitingCash->value, CashCollectionStatus::AwaitingCash->value, CashCollectionStatus::Discrepancy->value])
        ->and(CashCollection::query()->where('status', CashCollectionStatus::Discrepancy)->value('difference_amount'))->toBe(50_000)
        ->and(OrderRating::query()->count())->toBe(1)
        ->and($riyada->ratings_count)->toBe(1)
        ->and(app(PlatformSettings::class)->cash_purchase_mode)->toBe(CashPurchaseMode::Off);
});
