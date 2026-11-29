<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\IsAppendOnly;
use Database\Factories\OrderRatingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * The customer's rating of a delivered order (GS6-06): 1–5 stars and an optional comment, once
 * per order, shown on the store page under the abbreviated customer name. Written once.
 *
 * @property int $id
 * @property string $public_id
 * @property int $order_id
 * @property int $merchant_id
 * @property int $customer_id
 * @property int $stars
 * @property string|null $comment
 * @property Carbon $created_at
 * @property-read Order $order
 * @property-read Merchant $merchant
 * @property-read Customer $customer
 */
#[Fillable(['stars', 'comment'])]
#[Hidden(['id', 'order_id', 'merchant_id', 'customer_id'])]
class OrderRating extends Model
{
    /** @use HasFactory<OrderRatingFactory> */
    use HasFactory, HasPublicId, IsAppendOnly;

    public const null UPDATED_AT = null;

    public const int COMMENT_MAX = 500;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'comment' => null,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stars' => 'integer',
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
     * @return BelongsTo<Merchant, $this>
     */
    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
