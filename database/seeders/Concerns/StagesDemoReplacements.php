<?php

declare(strict_types=1);

namespace Database\Seeders\Concerns;

use App\Actions\Catalog\SetBranchStock;
use App\Actions\Fulfilment\AssignDriver;
use App\Actions\Fulfilment\HandOverOrder;
use App\Actions\Fulfilment\RevealPickupCode;
use App\Actions\Fulfilment\SendOrderWithDriver;
use App\Actions\Orders\AcceptOrder;
use App\Actions\Orders\MarkOrderReady;
use App\Actions\Replacements\RequestReplacement;
use App\Enums\Orders\FulfilmentMethod;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Driver;
use App\Models\Order;
use App\Models\ReplacementRequest;
use App\Models\User;
use App\Support\Calendar\BusinessDays;
use Carbon\CarbonImmutable;
use Database\Seeders\MerchantHomeDemoPlan;

/**
 * Places, delivers and dates the orders behind the demo replacement requests, opens each request through the customer
 * action and moves its dates back to the story's days (the actions run now).
 */
trait StagesDemoReplacements
{
    use DatesDemoDeliveries;
    use DrawsDemoDefectPhotos;
    use PlacesDemoOrders;

    /**
     * A delivered order of one product, delivered `$deliveredDaysAgo` days ago, and the customer's request on it.
     *
     * @param  array{0: string, 1: string}  $defect  the summary and the description
     */
    private function requestOn(User $staff, Customer $customer, Branch $branch, string $product, int $deliveredDaysAgo, CarbonImmutable $requestedAt, array $defect, string $reference, ?string $address = null): ReplacementRequest
    {
        $order = $this->deliveredOrder($staff, $customer, $branch, $product, $address);
        $delivered = MerchantHomeDemoPlan::at($deliveredDaysAgo, '16:40');
        $this->dated($order, $delivered->subHours(5), ['delivered_at' => $delivered]);

        if ($address !== null) {
            // The driver's steps on the delivery day, after the order was ready (3 hours after it was placed).
            $this->datedDelivery($order, ['assigned_at' => $delivered->subMinutes(100), 'dispatched_at' => $delivered->subMinutes(80), 'delivered_at' => $delivered]);
        }

        Order::query()->whereKey($order->id)->update(['closed_at' => null]);

        $item = $order->refresh()->items()->with('order')->firstOrFail();
        $request = RequestReplacement::run($customer, $item, $defect[0], $defect[1], $this->defectPhotos(2));
        $request->forceFill(['reference' => $reference])->save();
        $this->moveBack($request, ['created_at' => $requestedAt]);

        return $request->refresh();
    }

    /**
     * Dates the 2-business-day answer deadline of a request still waiting from its (moved) request time.
     */
    private function dueFromRequest(ReplacementRequest $request): ReplacementRequest
    {
        $this->moveBack($request, ['respond_by' => BusinessDays::after($request->created_at, ReplacementRequest::RESPONSE_BUSINESS_DAYS)]);

        return $request->refresh();
    }

    private function deliveredOrder(User $staff, Customer $customer, Branch $branch, string $product, ?string $address): Order
    {
        $this->pieceInStock($staff, $branch, $product);

        if ($address === null) {
            return $this->handOverPickup($staff, $branch, $this->order($customer, $branch, [$product]));
        }

        $order = $this->order($customer, $branch, [$product], fulfilment: FulfilmentMethod::Delivery, address: $address);
        MarkOrderReady::run($staff, AcceptOrder::run($staff, $order));
        $driver = $branch->drivers()->orderBy('id')->firstOrFail();
        $this->deliverByDriver($staff, $branch, $order->refresh(), $driver);

        return $order->refresh();
    }

    /**
     * Receives one piece of the product at the branch when the other demos left none available (as the owner would
     * through SetBranchStock), so the order or the replacement takes it and the row ends where it was.
     */
    private function pieceInStock(User $staff, Branch $branch, string $product): void
    {
        $variant = $this->variant($branch->merchant, $product);
        $row = $branch->stocks()->whereBelongsTo($variant, 'variant')->first();

        if ($row === null || $row->quantity - $row->reserved < 1) {
            SetBranchStock::run($staff, $variant, $branch, ($row === null ? 0 : $row->reserved) + 1);
        }
    }

    private function deliverByDriver(User $staff, Branch $branch, Order $order, Driver $driver): void
    {
        SendOrderWithDriver::run($staff, AssignDriver::run($staff, $order, $driver));
        $order->loadMissing('customer');
        HandOverOrder::run($staff, $branch, RevealPickupCode::run($order->customer, $order)->code, $order);
    }

    /**
     * Moves a request's dates back (every column given, as UTC).
     *
     * @param  array<string, CarbonImmutable|null>  $moments
     */
    private function moveBack(ReplacementRequest $request, array $moments): void
    {
        ReplacementRequest::query()->whereKey($request->id)->update(array_map(
            fn (?CarbonImmutable $at): ?string => $at?->utc()->toDateTimeString(),
            $moments,
        ));
    }
}
