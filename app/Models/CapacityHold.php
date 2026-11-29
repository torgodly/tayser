<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Customers\CapacityHoldStatus;
use App\Models\Concerns\HasPublicId;
use App\Support\Money\Lyd;
use Database\Factories\CapacityHoldFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * Part of a customer's monthly capacity held by another domain's record (an accepted order) until
 * it is released on rejection, expiry or when the installment plan takes over (docs/domain.md §8.3).
 *
 * @property int $id
 * @property string $public_id
 * @property int $customer_id
 * @property string $holder_type
 * @property int $holder_id
 * @property int $monthly_amount
 * @property CapacityHoldStatus $status
 * @property Carbon|null $released_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Fillable(['monthly_amount', 'status', 'released_at'])]
#[Hidden(['id', 'customer_id', 'holder_id', 'monthly_amount'])]
#[RouteKey('public_id')]
class CapacityHold extends Model
{
    /** @use HasFactory<CapacityHoldFactory> */
    use HasFactory, HasPublicId;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'held',
        'released_at' => null,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'monthly_amount' => 'integer',
            'status' => CapacityHoldStatus::class,
            'released_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function holder(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeHeld(Builder $query): void
    {
        $query->where('status', CapacityHoldStatus::Held);
    }

    public function monthlyAmount(): Lyd
    {
        return Lyd::ofDirham($this->monthly_amount);
    }

    public function isHeld(): bool
    {
        return $this->status === CapacityHoldStatus::Held;
    }
}
