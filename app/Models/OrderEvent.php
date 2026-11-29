<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Orders\OrderEventType;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\IsAppendOnly;
use Database\Factories\OrderEventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * One step on the order timeline with its actor: a staff user, the customer, or the system
 * (no actor). Written once, never changed.
 *
 * @property int $id
 * @property string $public_id
 * @property int $order_id
 * @property OrderEventType $type
 * @property string|null $actor_type
 * @property int|null $actor_id
 * @property array<string, mixed> $payload
 * @property Carbon $created_at
 */
#[Fillable(['type', 'payload'])]
#[Hidden(['id', 'order_id', 'actor_id'])]
class OrderEvent extends Model
{
    /** @use HasFactory<OrderEventFactory> */
    use HasFactory, HasPublicId, IsAppendOnly;

    public const null UPDATED_AT = null;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'actor_type' => null,
        'actor_id' => null,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => OrderEventType::class,
            'payload' => 'array',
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
     * @return MorphTo<Model, $this>
     */
    public function actor(): MorphTo
    {
        return $this->morphTo();
    }
}
