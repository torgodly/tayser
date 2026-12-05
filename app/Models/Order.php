<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Orders\FulfilmentMethod;
use App\Enums\Orders\OrderHoldReason;
use App\Enums\Orders\OrderRejectionReason;
use App\Enums\Orders\OrderSource;
use App\Enums\Orders\PaymentType;
use App\Enums\Plans\PlanDuration;
use App\Models\Concerns\HasFulfilment;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\HasReplacementRequests;
use App\Models\Contracts\LimitIncreaseSource;
use App\States\Orders\OrderStatus\OrderStatus;
use App\Support\Money\Lyd;
use App\Support\Money\Rate;
use Carbon\CarbonInterface;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;
use Spatie\ModelStates\HasStates;

/**
 * One merchant's part of a checkout or an in-store sale (docs/domain.md §4). Prices, the rate,
 * the plan and its schedule are locked at confirmation (ADR 0002 §7); each merchant sees only its
 * own order of a multi-store checkout (GS3-03).
 *
 * @property int $id
 * @property string $public_id
 * @property string|null $reference
 * @property int|null $checkout_id
 * @property int|null $sale_session_id
 * @property int $merchant_id
 * @property int $branch_id
 * @property int $customer_id
 * @property OrderSource $source
 * @property PaymentType $payment_type
 * @property FulfilmentMethod $fulfilment
 * @property string|null $delivery_address
 * @property PlanDuration|null $plan_months
 * @property int $rate_bps
 * @property int $total_amount
 * @property int $merchant_total_amount
 * @property int|null $monthly_amount
 * @property list<int>|null $schedule
 * @property OrderStatus $status
 * @property string|null $held_from
 * @property OrderHoldReason|null $hold_reason
 * @property OrderRejectionReason|null $rejection_reason
 * @property string|null $rejection_note
 * @property Carbon $respond_by
 * @property Carbon|null $deadline_paused_at
 * @property Carbon|null $deadline_reminded_at
 * @property Carbon|null $customer_decision_by
 * @property bool $auto_accepted
 * @property Carbon|null $accepted_at
 * @property int|null $accepted_by_id
 * @property Carbon|null $ready_at
 * @property Carbon|null $delivered_at
 * @property Carbon|null $closed_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Merchant $merchant
 * @property-read Branch $branch
 * @property-read Customer $customer
 */
#[Fillable(['source', 'payment_type', 'fulfilment', 'delivery_address', 'plan_months', 'rate_bps', 'total_amount', 'merchant_total_amount', 'monthly_amount', 'schedule', 'respond_by'])]
#[Hidden(['id', 'checkout_id', 'sale_session_id', 'merchant_id', 'branch_id', 'customer_id', 'accepted_by_id', 'rate_bps', 'merchant_total_amount'])]
#[RouteKey('public_id')]
class Order extends Model implements LimitIncreaseSource
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory, HasFulfilment, HasPublicId, HasReplacementRequests, HasStates;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'reference' => null,
        'checkout_id' => null,
        'sale_session_id' => null,
        'delivery_address' => null,
        'plan_months' => null,
        'monthly_amount' => null,
        'schedule' => null,
        'held_from' => null,
        'hold_reason' => null,
        'rejection_reason' => null,
        'rejection_note' => null,
        'deadline_paused_at' => null,
        'deadline_reminded_at' => null,
        'customer_decision_by' => null,
        'auto_accepted' => false,
        'accepted_at' => null,
        'accepted_by_id' => null,
        'ready_at' => null,
        'delivered_at' => null,
        'closed_at' => null,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'source' => OrderSource::class,
            'payment_type' => PaymentType::class,
            'fulfilment' => FulfilmentMethod::class,
            'plan_months' => PlanDuration::class,
            'rate_bps' => 'integer',
            'total_amount' => 'integer',
            'merchant_total_amount' => 'integer',
            'monthly_amount' => 'integer',
            'schedule' => 'array',
            'status' => OrderStatus::class,
            'hold_reason' => OrderHoldReason::class,
            'rejection_reason' => OrderRejectionReason::class,
            'respond_by' => 'datetime',
            'deadline_paused_at' => 'datetime',
            'deadline_reminded_at' => 'datetime',
            'customer_decision_by' => 'datetime',
            'auto_accepted' => 'boolean',
            'accepted_at' => 'datetime',
            'ready_at' => 'datetime',
            'delivered_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Checkout, $this>
     */
    public function checkout(): BelongsTo
    {
        return $this->belongsTo(Checkout::class);
    }

    /**
     * @return BelongsTo<SaleSession, $this>
     */
    public function saleSession(): BelongsTo
    {
        return $this->belongsTo(SaleSession::class);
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
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function acceptedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'accepted_by_id');
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * The plan created when an installment order is delivered (docs/domain.md §8.4).
     *
     * @return HasOne<InstallmentPlan, $this>
     */
    public function installmentPlan(): HasOne
    {
        return $this->hasOne(InstallmentPlan::class);
    }

    /**
     * @return HasMany<OrderEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(OrderEvent::class);
    }

    /**
     * Orders a branch-bound staff member may see: their own branch only (MW-1.0 seller, MW-3).
     *
     * @param  Builder<self>  $query
     */
    public function scopeVisibleTo(Builder $query, User $actor): void
    {
        $query->where('merchant_id', $actor->organization_id)
            ->when($actor->branch_id !== null, fn (Builder $scoped) => $scoped->where('branch_id', $actor->branch_id));
    }

    public function total(): Lyd
    {
        return Lyd::ofDirham($this->total_amount);
    }

    public function rate(): Rate
    {
        return Rate::ofBasisPoints($this->rate_bps);
    }

    /**
     * What the merchant keeps after Tayser's share (MW-3.1 «صافيك»): the merchant prices of the
     * accepted lines, since the customer price is the merchant price plus the share.
     */
    public function merchantNet(): Lyd
    {
        return Lyd::ofDirham($this->merchant_total_amount);
    }

    public function isInstallment(): bool
    {
        return $this->payment_type === PaymentType::Installment;
    }

    /**
     * Seconds left to answer, frozen while the bank is unreachable; negative once overdue.
     */
    public function secondsToRespond(CarbonInterface $now): int
    {
        return (int) ($this->deadline_paused_at ?? $now)->diffInSeconds($this->respond_by, false);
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
        return (string) $this->reference;
    }
}
