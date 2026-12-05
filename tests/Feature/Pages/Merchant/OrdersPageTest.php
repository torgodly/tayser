<?php

declare(strict_types=1);

use App\Actions\Orders\AcceptOrder;
use App\Actions\Orders\MarkOrderReady;
use App\Enums\Identity\MerchantRole;
use App\Enums\Orders\OrderHoldReason;
use App\Models\Branch;
use App\Models\BranchStock;
use App\Models\Order;
use App\Settings\OperationsSettings;
use App\Support\Orders\OrderHolds;
use App\Support\Orders\OrderLifecycle;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Maatwebsite\Excel\Facades\Excel;
use Tests\Support\Orders;

beforeEach(function (): void {
    Notification::fake();
    $this->branch = Orders::branch();
    $this->merchant = $this->branch->merchant;
    $this->phone = Orders::phone($this->branch);
    $this->headphones = Orders::headphones($this->branch);
    $this->owner = staffMember(MerchantRole::Owner, $this->merchant);
    $this->manager = staffMember(MerchantRole::BranchManager, branch: $this->branch);
    $this->seller = staffMember(MerchantRole::Seller, branch: $this->branch);
    $this->customer = Orders::customer();
});

it('opens on the new orders and lists every order with explicit fields, new first, and the deferred KPI counts', function (): void {
    $ready = MarkOrderReady::run($this->manager, AcceptOrder::run($this->manager, Orders::place($this->customer, $this->branch, $this->headphones)));
    $new = Orders::place($this->customer, $this->branch, $this->phone, $this->headphones);

    $this->actingAs($this->manager)->get(route('merchant.orders'))
        ->assertInertia(fn (Assert $page): Assert => $page->where('filters.status', 'new')->where('orders.meta.total', 1));

    $this->get(route('merchant.orders', ['status' => 'all']))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('merchant/orders')
            ->where('can', ['respond' => true, 'financials' => true, 'handover' => true, 'acceptance_settings' => true, 'prepare_partial' => false])
            ->where('branch.name', $this->branch->name)
            ->where('branch.acceptance_mode', 'manual')
            ->where('orders.meta.total', 2)
            ->has('orders.data.0', fn (Assert $row): Assert => $row
                ->where('public_id', $new->public_id)
                ->where('status', 'new')
                ->where('items', ['سامسونج Galaxy A55', 'سماعات JBL'])
                ->where('customer.phone', fn (string $phone): bool => str_contains($phone, '•••'))
                ->where('split', false)
                ->etc())
            ->where('orders.data.1.public_id', $ready->public_id)
            ->missing('orders.data.0.id')
            ->missing('orders.data.0.rate_bps')
            ->missing('orders.data.0.merchant_net_amount')
            ->missing('counts')
            ->where('order', null)
            ->loadDeferredProps(fn (Assert $reload): Assert => $reload
                ->where('counts.new', 1)->where('counts.ready', 1)->where('counts.due_soon', 0)));
});

it('filters by tab, search, pickup or delivery, way of paying and period', function (): void {
    $order = Orders::place($this->customer, $this->branch, $this->phone);

    $this->actingAs($this->manager)->get(route('merchant.orders', ['status' => 'new', 'search' => $order->reference]))
        ->assertInertia(fn (Assert $page): Assert => $page->where('filters.status', 'new')->where('orders.meta.total', 1));
    $this->get(route('merchant.orders', ['status' => 'ready']))
        ->assertInertia(fn (Assert $page): Assert => $page->where('orders.meta.total', 0));
    $this->get(route('merchant.orders', ['fulfilment' => 'delivery']))
        ->assertInertia(fn (Assert $page): Assert => $page->where('filters.fulfilment', 'delivery')->where('orders.meta.total', 0));
    $this->get(route('merchant.orders', ['payment' => 'cash', 'source' => 'app']))
        ->assertInertia(fn (Assert $page): Assert => $page->where('orders.meta.total', 0));
    $this->get(route('merchant.orders', ['from' => now()->subDay()->toDateString(), 'to' => now()->addDay()->toDateString(), 'status' => 'bogus']))
        ->assertInertia(fn (Assert $page): Assert => $page->where('filters.status', null)->where('orders.meta.total', 1));
});

it('pages the list on the server', function (): void {
    Order::factory()->count(11)->for($this->branch)->create();

    $this->actingAs($this->owner)->get(route('merchant.orders', ['page' => 2]))
        ->assertInertia(fn (Assert $page): Assert => $page->where('orders.meta.current_page', 2)->where('orders.meta.last_page', 2)->has('orders.data', 1));
});

it('opens the side panel with locked prices, stock, the plan and the store\'s net, but none of it for another store', function (): void {
    $order = Orders::place($this->customer, $this->branch, $this->phone);

    $this->actingAs($this->manager)->get(route('merchant.orders', ['order' => $order->public_id]))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('order.public_id', $order->public_id)
            ->where('order.items.0.merchant_unit_amount', $order->items()->sole()->merchant_installment_unit_amount)
            ->where('order.items.0.available', 4)
            ->where('order.merchant_net_amount', $order->merchant_total_amount)
            ->where('order.timeline.0.type', 'placed')
            ->where('order.hold', null)
            ->missing('order.rate_bps')
            ->missing('order.customer.national_id'));

    $other = Order::factory()->for(Orders::branch())->create();
    $this->get(route('merchant.orders', ['order' => $other->public_id]))->assertNotFound();
});

it('shows sellers their branch without the net or Tayser\'s share and without decisions', function (): void {
    OperationsSettings::fake(['sellers_respond_to_orders' => false]);
    $order = Orders::place($this->customer, $this->branch, $this->phone);
    $elsewhere = Branch::factory()->for($this->merchant)->create();
    Order::factory()->for($elsewhere)->create();

    $this->actingAs($this->seller)->get(route('merchant.orders', ['order' => $order->public_id]))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('can.respond', false)->where('can.financials', false)
            ->where('orders.meta.total', 1)
            ->missing('order.merchant_net_amount')
            ->missing('order.tayser_share_amount'));

    $this->post(route('merchant.orders.acceptance.store', $order))->assertForbidden();
});

it('explains a hold: the monthly difference only, and the branches that can take a sold-out order', function (): void {
    $order = Orders::place($this->customer, $this->branch, $this->phone);
    $dhahra = Branch::factory()->for($this->merchant)->create(['name' => 'فرع الظهرة']);
    $stock = new BranchStock(['quantity' => 2]);
    $stock->variant()->associate($this->phone);
    $stock->branch()->associate($dhahra)->save();
    BranchStock::query()->whereBelongsTo($this->branch)->update(['is_available' => false]);
    DB::transaction(fn () => app(OrderHolds::class)->hold(OrderLifecycle::lock($order), OrderHoldReason::OutOfStock));

    $this->actingAs($this->manager)->get(route('merchant.orders', ['order' => $order->public_id]))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('order.hold.reason', 'out_of_stock')
            ->where('order.hold.sold_out_item', 'سامسونج Galaxy A55')
            ->where('order.hold.transfer_branches', [['public_id' => $dhahra->public_id, 'name' => 'فرع الظهرة', 'available' => 2]])
            ->where('order.hold.difference_amount', null)
            ->missing('order.customer.available_amount'));
});

it('exports the filtered orders to Excel, and refuses people outside the store', function (): void {
    Excel::fake();
    Orders::place($this->customer, $this->branch, $this->phone);

    $this->actingAs($this->manager)->get(route('merchant.orders.export', ['status' => 'new']))->assertOk();
    Excel::assertDownloaded('tayser-orders-'.now()->setTimezone('Africa/Tripoli')->format('Y-m-d').'.xlsx');

    $this->actingAs(staffMember(MerchantRole::Owner, Orders::branch()->merchant))->get(route('merchant.orders', ['branch' => $this->branch->public_id]))->assertNotFound();
});
