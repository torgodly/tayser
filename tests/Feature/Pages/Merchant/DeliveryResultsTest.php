<?php

declare(strict_types=1);

use App\Actions\Fulfilment\AssignDriver;
use App\Actions\Fulfilment\HandOverOrder;
use App\Actions\Fulfilment\ReportDeliveryFailed;
use App\Enums\Fulfilment\DeliveryFailureReason;
use App\Enums\Identity\MerchantRole;
use App\Enums\Orders\PaymentType;
use App\Models\CashCollection;
use App\Models\Delivery;
use App\Models\DriverCashSettlement;
use App\Models\Order;
use App\Models\TayserOrganization;
use App\Support\Sms\SmsGateway;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Propaganistas\LaravelPhone\PhoneNumber;
use Tests\Support\Fulfilment;
use Tests\Support\Orders;

/**
 * MW4 QA: what the delivery and driver results carry for the UI: the driver's text (M5), the cash shortfall and
 * surplus (M2), the counting-error settlement (M3), the rescheduled reason and every order a driver carries.
 */
beforeEach(function (): void {
    Notification::fake();
    $this->branch = Orders::branch();
    $this->manager = staffMember(MerchantRole::BranchManager, branch: $this->branch);
    $this->manager->forceFill(['locale' => 'ar'])->save();
    $this->driver = Fulfilment::driver($this->branch);
    $this->actingAs($this->manager);
});

function cashOrderWithDriver(object $test): CashCollection
{
    $order = Fulfilment::readyOrder($test->manager, $test->branch, paymentType: PaymentType::Cash);
    Fulfilment::outWithDriver($test->manager, $order, $test->driver);
    HandOverOrder::run($test->manager, $test->branch, Fulfilment::code($order), $order);

    return CashCollection::query()->whereBelongsTo($order)->sole();
}

it('says whether the driver got the text on assigning and dispatching (driver_sms_sent)', function (): void {
    $order = Fulfilment::readyOrder($this->manager, $this->branch);
    $this->post(route('merchant.delivery.driver.store', $order), ['driver' => $this->driver->public_id])
        ->assertInertiaFlash('delivery_result.driver_sms_sent', true)->assertInertiaFlash('delivery_result.sms_status', 'sent');
    $this->post(route('merchant.delivery.dispatch.store', Delivery::query()->whereBelongsTo($order)->sole()))
        ->assertInertiaFlash('delivery_result.kind', 'dispatched')->assertInertiaFlash('delivery_result.driver_sms_sent', true);

    $unsent = Fulfilment::readyOrder($this->manager, $this->branch);
    app()->instance(SmsGateway::class, new class implements SmsGateway
    {
        public function send(PhoneNumber $to, string $message): void
        {
            throw new RuntimeException('SMS provider down');
        }
    });
    $this->post(route('merchant.delivery.driver.store', $unsent), ['driver' => $this->driver->public_id])
        ->assertInertiaFlash('delivery_result.driver_sms_sent', false)->assertInertiaFlash('delivery_result.sms_status', 'failed');
    app()->forgetInstance(SmsGateway::class);
    $this->post(route('merchant.delivery.dispatch.store', Delivery::query()->whereBelongsTo($unsent)->sole()))
        ->assertInertiaFlash('delivery_result.driver_sms_sent', false);
});

it('reads the cash amount as typed, with Arabic messages, and reports a surplus apart from a shortfall', function (): void {
    TayserOrganization::factory()->create();
    $cash = cashOrderWithDriver($this);
    $route = route('merchant.delivery.cash.store', $cash);

    $this->post($route, [])->assertSessionHasErrors(['received_amount' => 'أدخل المبلغ المستلم.']);
    $this->post($route, ['received_amount' => 'ثلاثمئة'])->assertSessionHasErrors(['received_amount' => 'أدخل المبلغ المستلم بالأرقام فقط، مثل 330 أو 330.500.']);
    $this->post($route, ['received_amount' => '1,5'])->assertSessionHasErrors('received_amount');
    $this->post($route, ['received_amount' => '-5'])->assertSessionHasErrors('received_amount');
    $this->post($route, ['received_amount' => '٤٠٣٠'])
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('delivery_result.kind', 'cash_discrepancy')
        ->assertInertiaFlash('delivery_result.cash_surplus', 70_000)
        ->assertInertiaFlash('delivery_result.cash_shortfall', 0);
});

it('settles a counting error through the settlement route with a required note (M3)', function (): void {
    TayserOrganization::factory()->create();
    $cash = cashOrderWithDriver($this);
    $this->post(route('merchant.delivery.cash.store', $cash), ['received_amount' => '3900']);
    $route = route('merchant.delivery.cash.settlement.store', $cash);

    $this->get(route('merchant.delivery.drivers'))->assertInertia(fn (Assert $page): Assert => $page
        ->where('drivers.data.0.cash_shortfall', 60_000)->where('drivers.data.0.cash_surplus', 0));
    $this->post($route, ['method' => 'counting_error'])->assertSessionHasErrors(['note' => 'اكتب ما حدث في العدّ في الملاحظة.']);
    $this->post($route, ['method' => ''])->assertSessionHasErrors(['method' => 'اختر كيف سُوّي الفرق.']);
    $this->post($route, ['method' => 'counting_error', 'note' => 'أعدنا العدّ والمبلغ كامل'])
        ->assertInertiaFlash('delivery_result.kind', 'settled')
        ->assertInertiaFlash('delivery_result.method', 'counting_error')
        ->assertInertiaFlash('delivery_result.amount', 60_000)
        ->assertInertiaFlash('delivery_result.cash_shortfall', 60_000);

    expect(DriverCashSettlement::query()->sole()->note)->toBe('أعدنا العدّ والمبلغ كامل');
    $this->get(route('merchant.delivery.drivers'))->assertInertia(fn (Assert $page): Assert => $page->where('drivers.data.0.cash_shortfall', 0));
});

it('says why a rescheduled delivery failed (the «السبب» row)', function (): void {
    $order = Fulfilment::readyOrder($this->manager, $this->branch);
    $attempt = ReportDeliveryFailed::run($this->manager, Fulfilment::outWithDriver($this->manager, $order, $this->driver), DeliveryFailureReason::Other, 'البوابة مقفلة');

    $this->post(route('merchant.delivery.reschedule.store', $attempt), [])
        ->assertInertiaFlash('delivery_result.kind', 'rescheduled')
        ->assertInertiaFlash('delivery_result.reason', 'other')
        ->assertInertiaFlash('delivery_result.reason_note', 'البوابة مقفلة');
});

it('lists every order a driver carries, whatever day it was assigned (the suspend dialog)', function (): void {
    $yesterday = Fulfilment::readyOrder($this->manager, $this->branch);
    $this->travel(-1)->days();
    $older = AssignDriver::run($this->manager, $yesterday, $this->driver);
    $this->travelBack();
    Delivery::query()->whereKey($older->id)->update(['updated_at' => now()->subDay()]);
    $today = Fulfilment::readyOrder($this->manager, $this->branch);
    Fulfilment::outWithDriver($this->manager, $today, $this->driver);

    $this->get(route('merchant.delivery.drivers', ['driver' => $this->driver->public_id]))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('driver.load_count', 2)
            ->has('driver.open_orders', 2)
            ->where('driver.open_orders', fn ($orders): bool => collect($orders)->pluck('order.reference')->sort()->values()->all() === collect([$yesterday, $today])->map(fn (Order $order): string => (string) $order->reference)->sort()->values()->all()));
});
