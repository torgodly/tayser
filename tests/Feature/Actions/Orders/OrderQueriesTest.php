<?php

declare(strict_types=1);

use App\Actions\Orders\AcceptOrder;
use App\Actions\Orders\CountMerchantOrders;
use App\Actions\Orders\CountPlatformOrders;
use App\Actions\Orders\ListMerchantOrders;
use App\Actions\Orders\ListPlatformOrders;
use App\Actions\Orders\ShowOrder;
use App\Data\Orders\OrderListFilter;
use App\Enums\Identity\BankRole;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\TayserRole;
use App\Enums\Orders\OrderSource;
use App\Enums\Orders\PaymentType;
use App\Models\Branch;
use App\Models\Order;
use App\Models\OrderItem;
use App\Settings\OperationsSettings;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\Support\Orders;

beforeEach(function (): void {
    Notification::fake();
    $this->branch = Orders::branch();
    $this->merchant = $this->branch->merchant;
    $this->owner = staffMember(MerchantRole::Owner, $this->merchant);
});

it('lists the store\'s orders with filters, new first, and never another store\'s part (GS3-03)', function (): void {
    $dahra = Branch::factory()->for($this->merchant)->create();
    $new = Order::factory()->for($this->branch)->create(['respond_by' => now()->addHours(5)]);
    $urgent = Order::factory()->for($this->branch)->create(['respond_by' => now()->addHour()]);
    $accepted = Order::factory()->for($this->branch)->accepted()->cash()->create();
    $inStore = Order::factory()->for($dahra)->ready()->inStore()->create();
    Order::factory()->create(); // another store

    $ids = fn (OrderListFilter $filter): array => ListMerchantOrders::run($this->owner, $this->merchant, $filter)->pluck('id')->all();

    expect($ids(new OrderListFilter))->toBe([$urgent->id, $new->id, $inStore->id, $accepted->id])
        ->and($ids(new OrderListFilter(tab: 'new')))->toBe([$urgent->id, $new->id])
        ->and($ids(new OrderListFilter(branch: $dahra)))->toBe([$inStore->id])
        ->and($ids(new OrderListFilter(paymentType: PaymentType::Cash)))->toBe([$accepted->id])
        ->and($ids(new OrderListFilter(source: OrderSource::InStore)))->toBe([$inStore->id])
        ->and($ids(new OrderListFilter(search: (string) $new->reference)))->toBe([$new->id])
        ->and($ids(new OrderListFilter(from: now()->addDay()->toImmutable())))->toBe([])
        ->and($ids(new OrderListFilter(tab: 'closed')))->toBe([]);
});

it('scopes branch-bound staff to their branch', function (): void {
    $dahra = Branch::factory()->for($this->merchant)->create();
    $mine = Order::factory()->for($this->branch)->create();
    Order::factory()->for($dahra)->create();
    $seller = staffMember(MerchantRole::Seller, branch: $this->branch);

    expect(ListMerchantOrders::run($seller, $this->merchant)->pluck('id')->all())->toBe([$mine->id])
        ->and(CountMerchantOrders::run($seller, $this->merchant)['new'])->toBe(1)
        ->and(CountMerchantOrders::run($this->owner, $this->merchant)['new'])->toBe(2);
});

it('counts the KPI cards', function (): void {
    Order::factory()->for($this->branch)->count(2)->create();
    Order::factory()->for($this->branch)->onHold()->create();
    Order::factory()->for($this->branch)->accepted()->create();
    Order::factory()->for($this->branch)->preparing()->create();
    Order::factory()->for($this->branch)->ready()->create();
    Order::factory()->for($this->branch)->delivered()->create();

    expect(CountMerchantOrders::run($this->owner, $this->merchant))
        ->toBe(['needs_action' => 3, 'new' => 2, 'preparing' => 2, 'ready' => 1, 'delivered_this_month' => 1]);
});

it('returns empty lists and zero counts for a new store', function (): void {
    expect(ListMerchantOrders::run($this->owner, $this->merchant)->total())->toBe(0)
        ->and(CountMerchantOrders::run($this->owner, $this->merchant)['needs_action'])->toBe(0);
});

it('lists without N+1 queries', function (): void {
    $count = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        ListMerchantOrders::run($this->owner, $this->merchant)->each(fn (Order $order): array => [$order->customer->name, $order->branch->name]);

        return count(DB::getQueryLog());
    };

    Order::factory()->for($this->branch)->create();
    $count(); // warms the permission cache
    $one = $count();
    Order::factory()->for($this->branch)->count(5)->create();

    expect($count())->toBe($one);
});

it('shows a merchant the masked customer, the lines and the timeline; the seller without money (MW-3.1)', function (): void {
    $phone = Orders::phone($this->branch);
    $customer = Orders::customer();
    $order = AcceptOrder::run($this->owner, Orders::place($customer, $this->branch, $phone));
    $seller = staffMember(MerchantRole::Seller, branch: $this->branch);

    $details = ShowOrder::run($this->owner, $order);
    $sellerView = ShowOrder::run($seller, $order);

    expect($details['customer']['name'])->toBe('سالم و.')
        ->and($details['customer']['phone'])->toMatch('/^09\d ••• \d{4}$/')
        ->and($details['merchant_net_amount'])->toBe(3_750_000)
        ->and($details['tayser_share_amount'])->toBe(750_000)
        ->and($details['items'][0]['unit_amount'])->toBe(4_500_000)
        ->and(array_column($details['timeline'], 'type'))->toBe(['placed', 'accepted'])
        ->and($details['timeline'][0]['actor'])->toBe(['kind' => 'customer', 'name' => 'سالم و.'])
        ->and($details['timeline'][1]['actor']['kind'])->toBe('staff')
        ->and($details)->not->toHaveKeys(['rate_bps', 'merchant'])
        ->and(json_encode($details))->not->toContain($customer->national_id)
        ->and($sellerView)->not->toHaveKeys(['merchant_net_amount', 'tayser_share_amount']);
});

it('lets Tayser monitor every order with the rate and its share, and nothing more (A-5.0, A-5.1)', function (): void {
    $operations = staffMember(TayserRole::Operations);
    $order = Order::factory()->for($this->branch)->create();
    Order::factory()->autoRejected()->create();
    OrderItem::factory()->for($order)->create();

    $details = ShowOrder::run($operations, $order);

    expect(ListPlatformOrders::run($operations)->total())->toBe(2)
        ->and(ListPlatformOrders::run($operations, new OrderListFilter(merchant: $this->merchant))->total())->toBe(1)
        ->and(CountPlatformOrders::run($operations))->toBe(['total' => 2, 'installment' => 2, 'cash' => 0, 'at_merchant' => 1, 'auto_rejected' => 1])
        ->and($details['rate_bps'])->toBe(2000)
        ->and($details['tayser_share_per_installment_amount'])->toBe(62_500)
        ->and(fn () => AcceptOrder::run($operations, $order))->toThrow(AuthorizationException::class)
        ->and(fn () => ListPlatformOrders::run(staffMember(TayserRole::Content)))->toThrow(AuthorizationException::class);
});

it('hides orders from other stores, other branches and banks', function (): void {
    OperationsSettings::fake(['sellers_respond_to_orders' => false]);
    $order = Order::factory()->for($this->branch)->create();
    $otherBranchManager = staffMember(MerchantRole::BranchManager, branch: Branch::factory()->for($this->merchant)->create());
    $seller = staffMember(MerchantRole::Seller, branch: $this->branch);
    $notFound = fn (AuthorizationException $e) => expect($e->status())->toBe(404);

    expect(fn () => ShowOrder::run(staffMember(MerchantRole::Owner), $order))->toThrow($notFound)
        ->and(fn () => ShowOrder::run($otherBranchManager, $order))->toThrow($notFound)
        ->and(fn () => ShowOrder::run(staffMember(BankRole::Manager), $order))->toThrow($notFound)
        ->and(fn () => ListMerchantOrders::run(staffMember(BankRole::Manager), $this->merchant))->toThrow($notFound)
        ->and(fn () => AcceptOrder::run($seller, $order))->toThrow(AuthorizationException::class)
        ->and(fn () => AcceptOrder::run($otherBranchManager, $order))->toThrow($notFound);
});
