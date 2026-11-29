<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\OrderItemComponentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One item of a bundle order line, as sold (ADR 0006 Orders §15 amended): the variant picked for
 * the bundle's product, with its name and options at the time. Each bundle bought takes one piece
 * of it, reserved under the line's stock reference.
 *
 * @property int $id
 * @property int $order_item_id
 * @property int $product_variant_id
 * @property string $name
 * @property string|null $options
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read OrderItem $orderItem
 * @property-read ProductVariant $variant
 */
#[Fillable(['name', 'options'])]
#[Hidden(['id', 'order_item_id', 'product_variant_id'])]
class OrderItemComponent extends Model
{
    /** @use HasFactory<OrderItemComponentFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['options' => null];

    /**
     * @return BelongsTo<OrderItem, $this>
     */
    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    /**
     * @return BelongsTo<ProductVariant, $this>
     */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }
}
