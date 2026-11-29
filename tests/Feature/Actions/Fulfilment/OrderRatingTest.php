<?php

declare(strict_types=1);

use App\Actions\Fulfilment\ListStoreRatings;
use App\Actions\Fulfilment\RateOrder;
use App\Exceptions\Fulfilment\FulfilmentRefusal;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderRating;
use Illuminate\Auth\Access\AuthorizationException;
use Tests\Support\Orders;

beforeEach(function (): void {
    $this->branch = Orders::branch();
    $this->merchant = $this->branch->merchant;
    $this->customer = Customer::factory()->active()->create(['name' => 'سالم الورفلي']);
    $this->order = Order::factory()->for($this->branch)->for($this->customer)->delivered()->create();
});

it('rates a delivered order once with stars and a comment, and moves the store\'s average (GS6-06)', function (): void {
    $rating = RateOrder::run($this->customer, $this->order, 4, '  التوصيل سريع  ');
    RateOrder::run($second = Customer::factory()->active()->create(['name' => 'نوال رمضان']), Order::factory()->for($this->branch)->for($second)->delivered()->create(), 5);

    $merchant = $this->merchant->refresh();
    expect($rating->comment)->toBe('التوصيل سريع')
        ->and([$merchant->ratings_count, $merchant->ratings_stars_total, $merchant->averageRatingTenths()])->toBe([2, 9, 45])
        ->and(fn () => RateOrder::run($this->customer, $this->order, 5))->toThrow(FulfilmentRefusal::class, 'already_rated')
        ->and($merchant->refresh()->ratings_count)->toBe(2)
        ->and(fn () => $rating->update(['stars' => 1]))->toThrow(LogicException::class);
});

it('shows ratings on the store page with the abbreviated name only, newest first', function (): void {
    RateOrder::run($this->customer, $this->order, 3, 'جيد');
    $page = ListStoreRatings::run($this->merchant->refresh());

    expect($page->count)->toBe(1)
        ->and($page->averageTenths)->toBe(30)
        ->and($page->ratings->items()[0]['customer'])->toBe('سالم و.')
        ->and(json_encode($page->ratings->items()))->not->toContain('الورفلي')
        ->and(ListStoreRatings::run(Orders::branch()->merchant)->averageTenths)->toBeNull();
});

it('refuses rating before delivery, out-of-range stars, a long comment, or another customer\'s order', function (): void {
    $ready = Order::factory()->for($this->branch)->for($this->customer)->ready()->create();

    expect(fn () => RateOrder::run($this->customer, $ready, 5))->toThrow(FulfilmentRefusal::class, 'not_delivered')
        ->and(fn () => RateOrder::run($this->customer, $this->order, 0))->toThrow(FulfilmentRefusal::class, 'stars_invalid')
        ->and(fn () => RateOrder::run($this->customer, $this->order, 6))->toThrow(FulfilmentRefusal::class, 'stars_invalid')
        ->and(fn () => RateOrder::run($this->customer, $this->order, 5, str_repeat('ك', 501)))->toThrow(FulfilmentRefusal::class, 'comment_too_long')
        ->and(fn () => RateOrder::run(Orders::customer(), $this->order, 5))->toThrow(AuthorizationException::class)
        ->and(OrderRating::query()->count())->toBe(0);
});
