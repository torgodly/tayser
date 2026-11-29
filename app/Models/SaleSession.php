<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Plans\PlanDuration;
use App\Enums\Sales\SaleSessionOutcome;
use App\Models\Concerns\HasPublicId;
use App\Models\Contracts\LimitIncreaseSource;
use App\States\Sales\SaleSessionStatus\SaleSessionStatus;
use Database\Factories\SaleSessionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;
use Spatie\ModelStates\HasStates;

/**
 * An in-store sale (MW-1.2, GS4-01..03). The seller's cart is linked to a customer by phone or by
 * a link code the customer scans (valid 10 minutes, stored hashed); the customer then has 30
 * minutes to pick a plan and confirm with their code. Nothing is reserved before confirmation.
 *
 * @property int $id
 * @property string $public_id
 * @property int $merchant_id
 * @property int $branch_id
 * @property int $seller_id
 * @property int|null $customer_id
 * @property string|null $customer_phone
 * @property list<array{variant_id: int, quantity: int, unit_amount: int}> $cart
 * @property PlanDuration|null $plan_months
 * @property string|null $link_code_hash
 * @property Carbon|null $link_code_expires_at
 * @property Carbon|null $confirm_by
 * @property SaleSessionOutcome|null $outcome
 * @property int|null $otp_challenge_id
 * @property SaleSessionStatus $status
 * @property Carbon|null $closed_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Merchant $merchant
 * @property-read Branch $branch
 * @property-read User $seller
 * @property-read Customer|null $customer
 */
#[Fillable(['cart', 'customer_phone', 'plan_months'])]
#[Hidden(['id', 'merchant_id', 'branch_id', 'seller_id', 'customer_id', 'link_code_hash', 'otp_challenge_id', 'cart'])]
#[RouteKey('public_id')]
class SaleSession extends Model implements LimitIncreaseSource
{
    /** @use HasFactory<SaleSessionFactory> */
    use HasFactory, HasPublicId, HasStates;

    public const int LINK_CODE_MINUTES = 10;

    public const int CONFIRM_MINUTES = 30;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'customer_id' => null,
        'customer_phone' => null,
        'plan_months' => null,
        'link_code_hash' => null,
        'link_code_expires_at' => null,
        'confirm_by' => null,
        'outcome' => null,
        'otp_challenge_id' => null,
        'closed_at' => null,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cart' => 'array',
            'plan_months' => PlanDuration::class,
            'link_code_expires_at' => 'datetime',
            'confirm_by' => 'datetime',
            'outcome' => SaleSessionOutcome::class,
            'status' => SaleSessionStatus::class,
            'closed_at' => 'datetime',
        ];
    }

    public static function hashLinkCode(string $code): string
    {
        return hash_hmac('sha256', strtoupper(trim($code)), (string) config('app.key'));
    }

    /**
     * @return BelongsTo<Merchant, $this>
     */
    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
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
     * @return HasOne<Order, $this>
     */
    public function order(): HasOne
    {
        return $this->hasOne(Order::class);
    }

    /**
     * Cart total at the prices the seller saw, in dirham.
     */
    public function cartTotalAmount(): int
    {
        return array_sum(array_map(fn (array $line): int => $line['unit_amount'] * $line['quantity'], $this->cart));
    }

    /**
     * Limit increases the store asked for from this sale (GS4-04).
     *
     * @return MorphMany<LimitIncreaseRequest, $this>
     */
    public function limitIncreaseRequests(): MorphMany
    {
        return $this->morphMany(LimitIncreaseRequest::class, 'source');
    }

    public function limitIncreaseMerchantId(): int
    {
        return $this->merchant_id;
    }

    public function isForCustomer(Customer $customer): bool
    {
        return $this->customer_id === $customer->id;
    }

    public function limitIncreaseReference(): string
    {
        return 'SS-'.strtoupper(substr($this->public_id, -6));
    }
}
