<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Fulfilment\DeliveryFailureReason;
use App\Enums\Fulfilment\DeliverySmsStatus;
use App\Enums\Orders\FulfilmentMethod;
use App\Models\Delivery;
use App\Models\Driver;
use App\Models\Order;
use App\States\Fulfilment\DeliveryStatus\Assigned;
use App\States\Fulfilment\DeliveryStatus\AwaitingDriver;
use App\States\Fulfilment\DeliveryStatus\Failed;
use App\States\Fulfilment\DeliveryStatus\Returned;
use App\States\Fulfilment\DeliveryStatus\WithDriver;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A first delivery attempt of a ready delivery order. Factory attempts do not move the order;
 * flow tests use the Fulfilment actions.
 *
 * @extends Factory<Delivery>
 */
class DeliveryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory()->ready()->state(['fulfilment' => FulfilmentMethod::Delivery, 'delivery_address' => 'طرابلس، الظهرة، شارع الجمهورية']),
            'attempt_no' => 1,
            'status' => AwaitingDriver::class,
        ];
    }

    public function assigned(?Driver $driver = null): static
    {
        return $this->state([
            'status' => Assigned::class,
            'driver_id' => $driver !== null ? $driver->id : fn (array $attributes): int => Driver::factory()
                ->create(['branch_id' => Order::query()->findOrFail((int) $attributes['order_id'])->branch_id])->id,
            'assigned_at' => now(),
            'sms_status' => DeliverySmsStatus::Sent,
            'sms_sent_at' => now(),
        ]);
    }

    public function withDriver(?Driver $driver = null): static
    {
        return $this->assigned($driver)->state(['status' => WithDriver::class, 'dispatched_at' => now()]);
    }

    public function failed(DeliveryFailureReason $reason = DeliveryFailureReason::CustomerUnreachable, ?Driver $driver = null): static
    {
        return $this->withDriver($driver)->state([
            'status' => Failed::class,
            'failed_at' => now(),
            'failure_reason' => $reason,
            'customer_choice_by' => now()->addHours(Delivery::CHOICE_HOURS),
        ]);
    }

    public function returned(): static
    {
        return $this->state(['status' => Returned::class, 'returned_at' => now(), 'pickup_by' => now()->addDays(Delivery::PICKUP_DAYS)]);
    }
}
