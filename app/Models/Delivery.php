<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Fulfilment\DeliveryFailureReason;
use App\Enums\Fulfilment\DeliverySmsStatus;
use App\Models\Concerns\HasPublicId;
use App\States\Fulfilment\DeliveryStatus\DeliveryStatus;
use Database\Factories\DeliveryFactory;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Spatie\ModelStates\HasStates;

/**
 * One attempt to deliver an order with the store's driver (MW-4.1/4.2). At most two attempts
 * per order; the second failure returns the order to the branch for 3 days.
 *
 * @property int $id
 * @property string $public_id
 * @property int $order_id
 * @property int|null $driver_id
 * @property int $attempt_no
 * @property DeliveryStatus $status
 * @property DeliverySmsStatus|null $sms_status
 * @property Carbon|null $sms_sent_at
 * @property Carbon|null $scheduled_for
 * @property Carbon|null $assigned_at
 * @property int|null $assigned_by_id
 * @property Carbon|null $dispatched_at
 * @property Carbon|null $delivered_at
 * @property Carbon|null $failed_at
 * @property DeliveryFailureReason|null $failure_reason
 * @property string|null $failure_note
 * @property Carbon|null $customer_choice_by
 * @property Carbon|null $returned_at
 * @property Carbon|null $pickup_by
 * @property Carbon|null $pickup_lapsed_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Order $order
 * @property-read Driver|null $driver
 */
#[Hidden(['id', 'order_id', 'driver_id', 'assigned_by_id'])]
#[RouteKey('public_id')]
class Delivery extends Model
{
    /** @use HasFactory<DeliveryFactory> */
    use HasFactory, HasPublicId, HasStates;

    public const int MAX_ATTEMPTS = 2;

    public const int CHOICE_HOURS = 24;

    public const int PICKUP_DAYS = 3;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'driver_id' => null,
        'sms_status' => null,
        'sms_sent_at' => null,
        'scheduled_for' => null,
        'assigned_at' => null,
        'assigned_by_id' => null,
        'dispatched_at' => null,
        'delivered_at' => null,
        'failed_at' => null,
        'failure_reason' => null,
        'failure_note' => null,
        'customer_choice_by' => null,
        'returned_at' => null,
        'pickup_by' => null,
        'pickup_lapsed_at' => null,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'attempt_no' => 'integer',
            'status' => DeliveryStatus::class,
            'sms_status' => DeliverySmsStatus::class,
            'sms_sent_at' => 'datetime',
            'scheduled_for' => 'datetime',
            'assigned_at' => 'datetime',
            'dispatched_at' => 'datetime',
            'delivered_at' => 'datetime',
            'failed_at' => 'datetime',
            'failure_reason' => DeliveryFailureReason::class,
            'customer_choice_by' => 'datetime',
            'returned_at' => 'datetime',
            'pickup_by' => 'datetime',
            'pickup_lapsed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return BelongsTo<Driver, $this>
     */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by_id');
    }

    public function isLastAttempt(): bool
    {
        return $this->attempt_no >= self::MAX_ATTEMPTS;
    }

    /**
     * Whether the driver got the order's text (MW-4.1): false while it is pending or after it failed, so staff call them.
     */
    public function driverSmsSent(): bool
    {
        return $this->sms_status === DeliverySmsStatus::Sent;
    }
}
