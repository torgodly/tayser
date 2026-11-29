<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Orders\CheckoutStatus;
use App\Enums\Orders\FulfilmentMethod;
use App\Enums\Orders\PaymentType;
use App\Models\Concerns\HasPublicId;
use Database\Factories\CheckoutFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A customer's cart across merchants (GS3-01, GS3-03). `cart` keeps internal ids and the prices
 * the customer was shown, so confirmation can tell when a price or stock changed (GS3-05); it
 * never leaves the server. Placing it creates one order per merchant.
 *
 * @property int $id
 * @property string $public_id
 * @property int $customer_id
 * @property PaymentType $payment_type
 * @property FulfilmentMethod $fulfilment
 * @property string|null $delivery_address
 * @property array{lines: list<array{variant_id?: int, bundle_id?: int, component_ids?: list<int>, branch_id: int, quantity: int, unit_amount: int}>, plans: array<int|string, int>} $cart
 * @property CheckoutStatus $status
 * @property int|null $otp_challenge_id
 * @property Carbon|null $placed_at
 * @property Carbon|null $cancelled_at
 * @property string|null $cancel_reason
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Customer $customer
 */
#[Fillable(['payment_type', 'fulfilment', 'delivery_address', 'cart', 'status'])]
#[Hidden(['id', 'customer_id', 'otp_challenge_id', 'cart'])]
#[RouteKey('public_id')]
class Checkout extends Model
{
    /** @use HasFactory<CheckoutFactory> */
    use HasFactory, HasPublicId;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'delivery_address' => null,
        'otp_challenge_id' => null,
        'placed_at' => null,
        'cancelled_at' => null,
        'cancel_reason' => null,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payment_type' => PaymentType::class,
            'fulfilment' => FulfilmentMethod::class,
            'cart' => 'array',
            'status' => CheckoutStatus::class,
            'placed_at' => 'datetime',
            'cancelled_at' => 'datetime',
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
     * @return BelongsTo<OtpChallenge, $this>
     */
    public function otpChallenge(): BelongsTo
    {
        return $this->belongsTo(OtpChallenge::class);
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
