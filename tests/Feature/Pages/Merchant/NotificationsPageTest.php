<?php

declare(strict_types=1);

use App\Enums\Identity\MerchantRole;
use App\Enums\Orders\OrderNotice;
use App\Models\User;
use App\Notifications\Orders\OrderNotification;
use Carbon\CarbonImmutable;
use Illuminate\Testing\Fluent\AssertableJson;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Orders;

function notifyNewOrder(User $user, string $reference = 'TS-10482'): string
{
    $user->notifyNow(new OrderNotification(OrderNotice::NewOrder, [
        'order' => '01hzzzzzzzzzzzzzzzzzzzzzzz',
        'reference' => $reference,
        'customer' => 'سالم و.',
        'respond_by' => now()->addDay()->toIso8601String(),
        'internal_note' => 'not for the browser',
    ], CarbonImmutable::now()));

    return (string) $user->notifications()->latest()->value('id');
}

beforeEach(function (): void {
    $this->manager = staffMember(MerchantRole::BranchManager, branch: Orders::branch());
});

it('lists the user\'s notifications, newest first, with allow-listed fields only', function (): void {
    notifyNewOrder($this->manager, 'TS-10481');
    $this->travel(1)->minute();
    notifyNewOrder($this->manager, 'TS-10482');
    notifyNewOrder(staffMember(MerchantRole::Seller));

    $this->actingAs($this->manager)->get(route('merchant.notifications.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('merchant/notifications')
            ->where('unread', 2)
            ->where('notifications.total', 2)
            ->has('notifications.data.0', fn (Assert $item): Assert => $item
                ->where('kind', 'orders.new_order')
                ->where('params', ['reference' => 'TS-10482', 'customer' => 'سالم و.'])
                ->where('target', '/merchant/orders')
                ->where('read', false)
                ->hasAll(['id', 'open_url', 'created_at'])));
});

it('serves the bell\'s feed as JSON', function (): void {
    notifyNewOrder($this->manager);

    $this->actingAs($this->manager)->getJson(route('merchant.notifications.feed'))
        ->assertOk()
        ->assertJson(fn (AssertableJson $json): AssertableJson => $json
            ->where('unread', 1)
            ->has('items', 1)
            ->where('items.0.kind', 'orders.new_order')
            ->missing('items.0.params.internal_note')
            ->etc());
});

it('opens a notification: marks it read and goes to its page', function (): void {
    $id = notifyNewOrder($this->manager);

    $this->actingAs($this->manager)->get(route('merchant.notifications.open', $id))->assertRedirect('/merchant/orders');

    expect($this->manager->unreadNotifications()->count())->toBe(0);
});

it('answers 404 for another user\'s notification', function (): void {
    $id = notifyNewOrder(staffMember(MerchantRole::Seller));

    $this->actingAs($this->manager)->get(route('merchant.notifications.open', $id))->assertNotFound();
});

it('marks every notification read', function (): void {
    notifyNewOrder($this->manager);
    notifyNewOrder($this->manager);

    $this->actingAs($this->manager)->from(route('merchant.notifications.index'))
        ->post(route('merchant.notifications.read'))
        ->assertRedirect(route('merchant.notifications.index'));

    expect($this->manager->unreadNotifications()->count())->toBe(0);
});

it('points a sale\'s notice at the sale', function (): void {
    $this->manager->notifyNow(new OrderNotification(OrderNotice::SaleConfirmed, ['sale_session' => '01hsale', 'customer' => 'سالم و.'], CarbonImmutable::now()));

    $this->actingAs($this->manager)->getJson(route('merchant.notifications.feed'))
        ->assertJsonPath('items.0.target', '/merchant/sales/new?session=01hsale');
});
