<?php

declare(strict_types=1);

use App\Enums\Fulfilment\CashCollectionStatus;
use App\Enums\Fulfilment\DriverStatus;
use App\Enums\Governance\CashPurchaseMode;
use App\Models\CashCollection;
use App\Models\Delivery;
use App\Models\Driver;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\OrderRating;
use App\Settings\PlatformSettings;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Notification;

beforeEach(function (): void {
    config(['app.demo_password' => 'demo-password-2026']);
    Notification::fake();
    $this->travelTo(CarbonImmutable::parse('2026-11-29 10:00', 'Africa/Tripoli')); // the demo is anchored to Figma's dates (October–November 2026)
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
        ->and(CashCollection::query()->where('status', CashCollectionStatus::Discrepancy)->sole())
        ->shortfall_amount->toBe(50_000)->surplus_amount->toBe(0)
        ->and(OrderRating::query()->count())->toBe(1)
        ->and($riyada->ratings_count)->toBe(1)
        ->and(app(PlatformSettings::class)->cash_purchase_mode)->toBe(CashPurchaseMode::Off);
});

it('dates each delivery step to its own moment of today\'s shift, after the order was ready (MW4 QA 5)', function (): void {
    $this->seed(DatabaseSeeder::class);
    $now = CarbonImmutable::now();
    $shiftStart = CarbonImmutable::parse('2026-11-29 08:00', 'Africa/Tripoli');
    $attempts = Delivery::query()->with('order.replacementRequests')->get();
    $stepsOf = fn (Delivery $attempt): array => array_filter([$attempt->assigned_at, $attempt->dispatched_at, $attempt->failed_at, $attempt->delivered_at, $attempt->returned_at]);
    $steps = $attempts->flatMap($stepsOf);
    // The replacement story's delivery (EX-2039) happened days ago; every other attempt is today's shift.
    $todays = $attempts->reject(fn (Delivery $attempt): bool => $attempt->order->replacementRequests->isNotEmpty())->flatMap($stepsOf);

    expect($steps->map->toDateTimeString()->unique()->count())->toBe($steps->count())
        ->and($todays)->not->toBeEmpty()
        ->and($todays->count())->toBeLessThan($steps->count())
        ->and($todays->every(fn ($at): bool => $at->betweenIncluded($shiftStart, $now)))->toBeTrue()
        ->and($steps->every(fn ($at): bool => $at->lessThanOrEqualTo($now)))->toBeTrue();

    foreach ($attempts as $attempt) {
        $ready = $attempt->order->ready_at;
        $chain = array_values(array_filter([$attempt->assigned_at, $attempt->dispatched_at, $attempt->delivered_at ?? $attempt->failed_at]));

        expect($ready === null || ($chain[0] ?? $attempt->returned_at)->greaterThanOrEqualTo($ready))->toBeTrue()
            ->and($chain)->toBe(collect($chain)->sortBy(fn ($at) => $at->getTimestamp())->values()->all());
    }

    $failed = Delivery::query()->whereNotNull('failed_at')->sole();
    expect($failed->customer_choice_by?->equalTo($failed->failed_at->addDay()))->toBeTrue();
});

it('accepts Figma\'s board rows the evening before, not on the last day of a past month', function (): void {
    $this->seed(DatabaseSeeder::class);

    $accepted = Order::query()->whereHas('customer', fn ($customer) => $customer->whereIn('name', ['خالد البرعصي', 'أسامة العبيدي']))
        ->where('fulfilment', 'delivery')->where('payment_type', 'cash')->whereNotNull('accepted_at')->pluck('accepted_at');

    expect($accepted)->toHaveCount(2)
        ->and($accepted->every(fn ($at): bool => $at->setTimezone('Africa/Tripoli')->toDateString() === '2026-11-28'))->toBeTrue();
});
