<?php

declare(strict_types=1);

use App\Actions\Fulfilment\ConfirmCashHandover;
use App\Actions\Fulfilment\HandOverOrder;
use App\Enums\Fulfilment\CashSettlementMethod;
use App\Enums\Fulfilment\DriverStatus;
use App\Enums\Identity\MerchantRole;
use App\Enums\Orders\PaymentType;
use App\Exports\Fulfilment\DriversExport;
use App\Models\CashCollection;
use App\Models\Driver;
use App\Models\DriverCashSettlement;
use App\Models\TayserOrganization;
use App\States\Fulfilment\DeliveryStatus\AwaitingDriver;
use App\Support\Money\Lyd;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Maatwebsite\Excel\Facades\Excel;
use Tests\Support\Fulfilment;
use Tests\Support\Orders;

beforeEach(function (): void {
    Notification::fake();
    $this->branch = Orders::branch();
    $this->merchant = $this->branch->merchant;
    $this->owner = staffMember(MerchantRole::Owner, $this->merchant);
    $this->manager = staffMember(MerchantRole::BranchManager, branch: $this->branch);
    $this->driver = Fulfilment::driver($this->branch);
});

it('lists the registry with its KPI counts, what each driver carries and who suspended whom', function (): void {
    Fulfilment::outWithDriver($this->manager, Fulfilment::readyOrder($this->manager, $this->branch), $this->driver);
    $suspended = Fulfilment::driver($this->branch, 'حمزة الفيتوري');
    $this->actingAs($this->manager)->post(route('merchant.delivery.drivers.suspension.store', $suspended))
        ->assertInertiaFlash('delivery_result.kind', 'driver_suspended');

    $this->get(route('merchant.delivery.drivers'))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('merchant/drivers')
            ->where('counts', ['active' => 1, 'with_orders' => 1, 'suspended' => 1, 'cash_in_custody_amount' => 0])
            ->where('drivers.meta.total', 2)
            ->has('drivers.data.0', fn (Assert $row): Assert => $row
                ->where('short_name', 'فرج ك.')
                ->where('load_count', 1)
                ->where('phone_masked', fn (string $phone): bool => str_contains($phone, '•••'))
                ->missing('id')->missing('merchant_id')
                ->etc())
            ->where('drivers.data.1.status', 'suspended')
            ->where('drivers.data.1.suspended_by', $this->manager->name)
            ->where('driver', null));

    $this->get(route('merchant.delivery.drivers', ['status' => 'suspended', 'search' => 'حمزة']))
        ->assertInertia(fn (Assert $page): Assert => $page->where('drivers.meta.total', 1)->where('filters.status', 'suspended'));
});

it('opens a driver with their orders today and open cash; other stores and branches answer 404', function (): void {
    $this->actingAs($this->manager)->get(route('merchant.delivery.drivers', ['driver' => $this->driver->public_id]))
        ->assertInertia(fn (Assert $page): Assert => $page->where('driver.public_id', $this->driver->public_id)->has('driver.today')->has('driver.cash'));

    $elsewhere = Fulfilment::driver(Orders::branch());
    $this->get(route('merchant.delivery.drivers', ['driver' => $elsewhere->public_id]))->assertNotFound();
    $this->post(route('merchant.delivery.drivers.suspension.store', $elsewhere))->assertNotFound();
});

it('keeps the registry from sellers', function (): void {
    $this->actingAs(staffMember(MerchantRole::Seller, branch: $this->branch));

    $this->get(route('merchant.delivery.drivers'))->assertForbidden();
    $this->post(route('merchant.delivery.drivers.store'), ['name' => 'سالم', 'phone' => '0925550199', 'branch' => $this->branch->public_id])->assertForbidden();
});

it('adds and edits a driver; a phone another driver has is refused with their name', function (): void {
    $this->actingAs($this->manager)->from(route('merchant.delivery.drivers'));
    $fields = ['name' => 'سالم فرحات', 'phone' => '091 220 2201', 'branch' => $this->branch->public_id, 'vehicle' => 'فان'];

    $this->post(route('merchant.delivery.drivers.store'), [...$fields, 'name' => ''])->assertSessionHasErrors('name');
    $this->post(route('merchant.delivery.drivers.store'), $fields)
        ->assertSessionHasNoErrors()->assertInertiaFlash('delivery_result.kind', 'driver_added')->assertInertiaFlash('delivery_result.driver.short_name', 'سالم ف.');
    $this->post(route('merchant.delivery.drivers.store'), [...$fields, 'name' => 'محمد علي'])
        ->assertSessionHasErrors(['phone' => __('fulfilment.refusals.phone_taken', ['driver' => 'سالم ف.'])]);

    $salem = Driver::query()->where('name', 'سالم فرحات')->sole();
    $this->put(route('merchant.delivery.drivers.update', $salem), [...$fields, 'vehicle' => 'سيارة صغيرة'])
        ->assertInertiaFlash('delivery_result.kind', 'driver_updated');
    expect($salem->refresh()->vehicle)->toBe('سيارة صغيرة');
});

it('suspends a driver, puts their assigned orders back waiting, and reactivates them', function (): void {
    $order = Fulfilment::readyOrder($this->manager, $this->branch);
    $this->actingAs($this->manager)->post(route('merchant.delivery.driver.store', $order), ['driver' => $this->driver->public_id]);

    $this->post(route('merchant.delivery.drivers.suspension.store', $this->driver))->assertInertiaFlash('delivery_result.kind', 'driver_suspended');
    expect($this->driver->refresh()->status)->toBe(DriverStatus::Suspended)
        ->and($order->deliveries()->sole()->status)->toBeInstanceOf(AwaitingDriver::class);

    $this->post(route('merchant.delivery.drivers.reactivation.store', $this->driver))->assertInertiaFlash('delivery_result.kind', 'driver_reactivated');
    expect($this->driver->refresh()->status)->toBe(DriverStatus::Active);
});

it('settles a cash difference by agreement once, saved with the actor', function (): void {
    TayserOrganization::factory()->create();
    $order = Fulfilment::readyOrder($this->manager, $this->branch, paymentType: PaymentType::Cash);
    Fulfilment::outWithDriver($this->manager, $order, $this->driver);
    HandOverOrder::run($this->manager, $this->branch, Fulfilment::code($order), $order);
    $cash = ConfirmCashHandover::run($this->manager, CashCollection::query()->whereBelongsTo($order)->sole(), Lyd::ofDirham($order->total_amount - 50_000));
    $this->actingAs($this->manager);

    $this->get(route('merchant.delivery.drivers'))->assertInertia(fn (Assert $page): Assert => $page->where('drivers.data.0.cash_shortfall', 50_000)->where('drivers.data.0.cash_surplus', 0));
    $this->post(route('merchant.delivery.cash.settlement.store', $cash), ['method' => 'forgiven'])->assertSessionHasErrors('method');
    $this->post(route('merchant.delivery.cash.settlement.store', $cash), ['method' => 'deducted_by_agreement'])
        ->assertInertiaFlash('delivery_result.kind', 'settled')->assertInertiaFlash('delivery_result.amount', 50_000);
    $this->post(route('merchant.delivery.cash.settlement.store', $cash), ['method' => 'handed_over'])->assertSessionHasErrors('order');

    expect(DriverCashSettlement::query()->sole())
        ->method->toBe(CashSettlementMethod::DeductedByAgreement)
        ->settled_by_id->toBe($this->manager->id);
});

it('exports the registry', function (): void {
    Excel::fake();

    $this->actingAs($this->owner)->get(route('merchant.delivery.drivers.export', ['status' => 'active']))->assertOk();
    Excel::assertDownloaded('tayser-drivers-'.now('Africa/Tripoli')->format('Y-m-d').'.xlsx', function (DriversExport $export): bool {
        $rows = iterator_to_array($export->generator(), false);

        return count($rows) === 1 && $rows[0][0] === 'فرج الككلي';
    });
});
