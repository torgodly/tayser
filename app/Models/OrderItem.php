<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Orders\OrderItemStatus;
use App\Enums\Orders\OrderRejectionReason;
use App\Enums\Plans\PlanDuration;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\HasReplacementRequests;
use App\Support\Money\Lyd;
use Database\Factories\OrderItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

/**
 * An order line and its snapshot (ADR 0002 §7): the rate, both merchant prices, both customer
 * prices, the plan months and the line's own schedule. The line is the holder of its share of
 * the customer's capacity and of its stock reservation, so a partial rejection releases exactly
 * the rejected lines. A line is a variant or a bundle; a bundle line keeps its items as
 * components and reserves one piece of each per bundle bought.
 *
 * @property int $id
 * @property string $public_id
 * @property int $order_id
 * @property int|null $product_variant_id
 * @property int|null $bundle_id
 * @property string $name
 * @property string|null $options
 * @property int $quantity
 * @property int $rate_bps
 * @property int|null $merchant_installment_unit_amount
 * @property int|null $merchant_cash_unit_amount
 * @property int|null $customer_installment_unit_amount
 * @property int|null $customer_cash_unit_amount
 * @property int $unit_amount
 * @property int $line_amount
 * @property PlanDuration|null $plan_months
 * @property int|null $monthly_amount
 * @property list<int>|null $schedule
 * @property OrderItemStatus $status
 * @property OrderRejectionReason|null $rejection_reason
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Order $order
 * @property-read ProductVariant|null $variant
 * @property-read Bundle|null $bundle
 * @property-read Collection<int, OrderItemComponent> $components
 */
#[Fillable([
    'name', 'options', 'quantity', 'rate_bps', 'merchant_installment_unit_amount', 'merchant_cash_unit_amount',
    'customer_installment_unit_amount', 'customer_cash_unit_amount', 'unit_amount', 'line_amount', 'plan_months',
    'monthly_amount', 'schedule', 'status',
])]
#[Hidden(['id', 'order_id', 'product_variant_id', 'bundle_id', 'rate_bps', 'merchant_installment_unit_amount', 'merchant_cash_unit_amount'])]
#[RouteKey('public_id')]
class OrderItem extends Model
{
    /** @use HasFactory<OrderItemFactory> */
    use HasFactory, HasPublicId, HasReplacementRequests;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'options' => null,
        'status' => 'pending',
        'rejection_reason' => null,
        'plan_months' => null,
        'monthly_amount' => null,
        'schedule' => null,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'rate_bps' => 'integer',
            'merchant_installment_unit_amount' => 'integer',
            'merchant_cash_unit_amount' => 'integer',
            'customer_installment_unit_amount' => 'integer',
            'customer_cash_unit_amount' => 'integer',
            'unit_amount' => 'integer',
            'line_amount' => 'integer',
            'plan_months' => PlanDuration::class,
            'monthly_amount' => 'integer',
            'schedule' => 'array',
            'status' => OrderItemStatus::class,
            'rejection_reason' => OrderRejectionReason::class,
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
     * @return BelongsTo<ProductVariant, $this>
     */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    /**
     * @return BelongsTo<Bundle, $this>
     */
    public function bundle(): BelongsTo
    {
        return $this->belongsTo(Bundle::class);
    }

    /**
     * @return HasMany<OrderItemComponent, $this>
     */
    public function components(): HasMany
    {
        return $this->hasMany(OrderItemComponent::class)->orderBy('id');
    }

    public function isBundle(): bool
    {
        return $this->bundle_id !== null;
    }

    /**
     * What the line takes from stock at its branch: the variant times the quantity, or one piece
     * of each bundle item per bundle bought. Needs variant or components.variant loaded.
     *
     * @return list<array{variant: ProductVariant, quantity: int}>
     */
    public function stockUnits(): array
    {
        if (! $this->isBundle()) {
            return [['variant' => $this->variant ?? throw new \LogicException('A product line has a variant.'), 'quantity' => $this->quantity]];
        }

        return array_values($this->components->map(fn (OrderItemComponent $component): array => ['variant' => $component->variant, 'quantity' => $this->quantity])->all());
    }

    /**
     * The products the line sells. Needs variant.product or components.variant.product loaded.
     *
     * @return list<Product>
     */
    public function soldProducts(): array
    {
        return array_map(fn (array $unit): Product => $unit['variant']->product, $this->stockUnits());
    }

    /**
     * @return MorphMany<CapacityHold, $this>
     */
    public function capacityHolds(): MorphMany
    {
        return $this->morphMany(CapacityHold::class, 'holder');
    }

    public function lineTotal(): Lyd
    {
        return Lyd::ofDirham($this->line_amount);
    }

    /**
     * The merchant's own price for the line under the order's payment type: what it keeps.
     */
    public function merchantLineAmount(bool $installment): int
    {
        $unit = $installment ? $this->merchant_installment_unit_amount : $this->merchant_cash_unit_amount;

        return (int) $unit * $this->quantity;
    }

    /**
     * The monthly capacity this line holds: its largest installment (the last one absorbs the
     * rounding and may be a few dirham more than the regular one).
     */
    public function capacityAmount(): Lyd
    {
        return Lyd::ofDirham($this->schedule === null || $this->schedule === [] ? 0 : max($this->schedule));
    }

    /**
     * The idempotency key of this line's stock movements at a branch. A transfer to another branch
     * reserves under a new key, since a released reference cannot be reserved again.
     */
    public function stockReference(int $branchId): string
    {
        return "order_item:{$this->public_id}@{$branchId}";
    }

    public function isRejected(): bool
    {
        return $this->status === OrderItemStatus::Rejected;
    }
}
