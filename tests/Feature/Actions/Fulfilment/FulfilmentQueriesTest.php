<?php

declare(strict_types=1);

use App\Actions\Fulfilment\ListAssignableDrivers;
use App\Actions\Fulfilment\ListDrivers;
use App\Actions\Fulfilment\ShowDeliveryBoard;
use App\Actions\Fulfilment\ShowDeliveryDetails;
use App\Actions\Fulfilment\ShowDriver;
use App\Actions\Fulfilment\TrackOrderDelivery;
use App\Data\Fulfilment\DeliveryBoardFilter;
use App\Data\Fulfilment\DriverListFilter;
use App\Enums\Fulfilment\DeliveryBoardTab;
use App\Enums\Fulfilment\DriverStatus;
use App\Enums\Identity\BankRole;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\TayserRole;
use App\Enums\Orders\FulfilmentMethod;
use App\Models\Branch;
use App\Models\CashCollection;
use App\Models\Delivery;
use App\Models\Driver;
use App\Models\Order;
use App\States\Orders\OrderStatus\DeliveryFailed;
use App\States\Orders\OrderStatus\WithDriver;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Tests\Support\Orders;

beforeEach(function (): void {
    $this->branch = Orders::branch();
    $this->merchant = $this->branch->merchant;
    $this->manager = staffMember(MerchantRole::BranchManager, branch: $this->branch);
    $this->driver = Driver::factory()->for($this->branch)->create(['merchant_id' => $this->merchant->id, 'name' => 'فرج الككلي']);
    $delivery = ['fulfilment' => FulfilmentMethod::Delivery, 'delivery_address' => 'الظهرة'];
    $onBranch = fn () => Order::factory()->for($this->branch);

    $onBranch()->ready()->create();
    $onBranch()->ready()->create($delivery);
    Delivery::factory()->for($onBranch()->ready()->create($delivery))->assigned($this->driver)->create();
    Delivery::factory()->for($onBranch()->ready()->create([...$delivery, 'status' => WithDriver::class]))->withDriver($this->driver)->create();
    Delivery::factory()->for($onBranch()->ready()->create([...$delivery, 'status' => DeliveryFailed::class]))->failed(driver: $this->driver)->create();
    CashCollection::factory()->for($onBranch()->cash()->delivered()->create($delivery))->create(['driver_id' => $this->driver->id]);
    Order::factory()->ready()->create();
});

it('counts every board tab and lists every order to hand over or settle (MW-4.0)', function (): void {
    $board = ShowDeliveryBoard::run($this->manager, $this->merchant);

    expect($board->counts)->toBe(['in_branch' => 1, 'awaiting_driver' => 1, 'assigned' => 1, 'with_driver' => 1, 'failed' => 1, 'awaiting_cash' => 1])
        ->and($board->rows->total())->toBe(6)
        ->and($board->failedToday)->toBe(1)
        ->and($board->cashWithDriversAmount)->toBe(3_960_000)
        ->and(collect($board->rows->items())->pluck('tab')->sort()->values()->all())->toBe(['assigned', 'awaiting_cash', 'awaiting_driver', 'failed', 'in_branch', 'with_driver']);
});

it('filters by tab and searches by driver name or reference', function (): void {
    $assigned = ShowDeliveryBoard::run($this->manager, $this->merchant, new DeliveryBoardFilter(tab: DeliveryBoardTab::Assigned));
    $byDriver = ShowDeliveryBoard::run($this->manager, $this->merchant, new DeliveryBoardFilter(search: 'فرج'));

    expect($assigned->rows->total())->toBe(1)
        ->and($assigned->rows->items()[0]['delivery']['driver']['name'])->toBe('فرج الككلي')
        ->and($byDriver->rows->total())->toBe(3)
        ->and(json_encode($assigned->rows->items()))->not->toContain('"id"');
});

it('loads the board in a fixed number of queries', function (): void {
    $queries = function (int $perPage): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        ShowDeliveryBoard::run($this->manager, $this->merchant, new DeliveryBoardFilter(perPage: $perPage));

        return count(DB::getQueryLog());
    };

    $queries(20);
    $before = $queries(20);
    $driver = Driver::factory()->for($this->branch)->create(['merchant_id' => $this->merchant->id]);
    Delivery::factory()->count(3)->for(Order::factory()->for($this->branch)->ready()->create(['fulfilment' => FulfilmentMethod::Delivery]))
        ->sequence(fn ($sequence) => ['attempt_no' => $sequence->index + 1])->assigned($driver)->create();

    expect($queries(20))->toBe($before);
});

it('shows a branch-bound seller only their branch, Tayser any store read-only, and a bank nothing', function (): void {
    $dahra = Branch::factory()->for($this->merchant)->create();
    Order::factory()->for($dahra)->ready()->create();
    $operations = staffMember(TayserRole::Operations);

    expect(ShowDeliveryBoard::run(staffMember(MerchantRole::Seller, branch: $this->branch), $this->merchant)->rows->total())->toBe(6)
        ->and(ShowDeliveryBoard::run($operations, $this->merchant)->rows->total())->toBe(7)
        ->and(ListDrivers::run($operations, $this->merchant)->rows->total())->toBe(1)
        ->and(fn () => ShowDeliveryBoard::run(staffMember(BankRole::Manager), $this->merchant))->toThrow(fn (AuthorizationException $e) => expect($e->status())->toBe(404))
        ->and(fn () => ListAssignableDrivers::run($operations, Order::factory()->for($this->branch)->ready()->create()))->toThrow(AuthorizationException::class);
});

it('details a delivery with its attempts, code state and timeline, never the code itself (MW-4.1)', function (): void {
    $order = Order::query()->whereState('status', DeliveryFailed::class)->sole();
    $details = ShowDeliveryDetails::run($this->manager, $order);

    expect($details['tab'])->toBe('failed')
        ->and($details['deliveries'][0]['status'])->toBe('failed')
        ->and($details['deliveries'][0]['failure_reason'])->toBe('customer_unreachable')
        ->and($details['pickup_code'])->toBeNull()
        ->and($details)->toHaveKey('timeline')
        ->and($details)->not->toHaveKeys(['merchant_net_amount', 'rate_bps']);
});

it('lists drivers with their load and cash in custody, and the registry KPIs (MW-4.4)', function (): void {
    Driver::factory()->suspended()->for($this->branch)->create(['merchant_id' => $this->merchant->id]);
    $board = ListDrivers::run($this->manager, $this->merchant);
    $farag = collect($board->rows->items())->firstWhere('name', 'فرج الككلي');

    expect([$board->active, $board->withOrders, $board->suspended, $board->cashInCustodyAmount])->toBe([1, 1, 1, 3_960_000])
        ->and($farag['load_count'])->toBe(2)
        ->and($farag['out_count'])->toBe(1)
        ->and($farag['cash_in_custody_amount'])->toBe(3_960_000)
        ->and(ListDrivers::run($this->manager, $this->merchant, new DriverListFilter(status: DriverStatus::Suspended))->rows->total())->toBe(1)
        ->and(ListDrivers::run($this->manager, $this->merchant, new DriverListFilter(search: (string) $this->driver->phone->formatNational()))->rows->total())->toBe(1)
        ->and(fn () => ListDrivers::run(staffMember(MerchantRole::Seller, branch: $this->branch), $this->merchant))->toThrow(AuthorizationException::class);
});

it('lists drivers in a fixed number of queries', function (): void {
    Driver::factory()->count(3)->for($this->branch)->create(['merchant_id' => $this->merchant->id]);
    $queries = function (int $perPage): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        ListDrivers::run($this->manager, $this->merchant, new DriverListFilter(perPage: $perPage));

        return count(DB::getQueryLog());
    };

    $queries(20);

    expect($queries(1))->toBe($queries(20));
});

it('shows a driver\'s day and cash, and the drivers to assign least loaded first', function (): void {
    $other = Driver::factory()->for($this->branch)->create(['merchant_id' => $this->merchant->id, 'name' => 'علي بن عمران']);
    $details = ShowDriver::run($this->manager, $this->driver);

    expect($details['load_count'])->toBe(2)
        ->and($details['today'])->toHaveCount(3)
        ->and($details['cash'][0]['expected_amount'])->toBe(3_960_000)
        ->and(collect(ListAssignableDrivers::run($this->manager, Order::factory()->for($this->branch)->ready()->create()))->pluck('public_id')->all())
        ->toBe([$other->public_id, $this->driver->public_id]);
});

it('lets the customer follow the delivery without the driver\'s phone (GS6-02)', function (): void {
    $order = Order::query()->whereState('status', WithDriver::class)->with('customer')->sole();
    $tracking = TrackOrderDelivery::run($order->customer, $order);

    expect($tracking['stage'])->toBe('with_driver')
        ->and($tracking['delivery']['driver'])->toBe('فرج')
        ->and(json_encode($tracking))->not->toContain($this->driver->phone->formatE164())
        ->and(fn () => TrackOrderDelivery::run(Orders::customer(), $order))->toThrow(AuthorizationException::class);
});
