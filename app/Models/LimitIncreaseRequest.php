<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\LimitIncrease\LimitIncreaseReason;
use App\Enums\LimitIncrease\LimitIncreaseRejectionReason;
use App\Enums\LimitIncrease\LimitIncreaseStage;
use App\Models\Concerns\HasPublicId;
use App\Models\Contracts\LimitIncreaseSource;
use App\States\LimitIncrease\AwaitingCustomer;
use App\States\LimitIncrease\LimitIncreaseStatus;
use App\Support\Money\Lyd;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\LimitIncreaseRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Spatie\ModelStates\HasStates;

/**
 * A merchant's request to raise one customer's monthly limit (LR-YYYY-####, MW8, B-4). The customer
 * consents within 48 hours, then their bank decides within 48 hours. Amounts are monthly: the
 * requested increase, the bank's approved one (≤ requested) and the shortfall that started it
 * (MW-9.2). The ratios before and after are recorded when the bank approves.
 *
 * @property int $id
 * @property string $public_id
 * @property string $reference
 * @property int $merchant_id
 * @property int|null $branch_id
 * @property int $customer_id
 * @property int $bank_id
 * @property int $requested_by_id
 * @property string|null $source_type
 * @property int|null $source_id
 * @property int $requested_amount
 * @property int|null $shortfall_amount
 * @property LimitIncreaseReason $reason
 * @property string|null $reason_note
 * @property LimitIncreaseStatus $status
 * @property CarbonImmutable $customer_deadline_at
 * @property CarbonImmutable|null $last_reminded_at
 * @property int $reminder_count
 * @property CarbonImmutable|null $customer_responded_at
 * @property CarbonImmutable|null $bank_deadline_at
 * @property int|null $recommended_by_id
 * @property int|null $recommended_amount
 * @property string|null $recommendation_note
 * @property CarbonImmutable|null $recommended_at
 * @property int|null $approved_amount
 * @property int|null $previous_ratio_bps
 * @property int|null $approved_ratio_bps
 * @property int|null $decided_by_id
 * @property CarbonImmutable|null $decided_at
 * @property LimitIncreaseRejectionReason|null $rejection_reason
 * @property string|null $rejection_note
 * @property LimitIncreaseStage|null $expired_stage
 * @property CarbonImmutable|null $closed_at
 * @property CarbonImmutable|null $next_allowed_at
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 * @property-read (Model&LimitIncreaseSource)|null $source
 */
#[Fillable(['reference', 'requested_amount', 'shortfall_amount', 'reason', 'reason_note', 'customer_deadline_at'])]
#[Hidden(['id', 'merchant_id', 'branch_id', 'customer_id', 'bank_id', 'requested_by_id', 'source_id', 'recommended_by_id', 'decided_by_id', 'previous_ratio_bps', 'approved_ratio_bps'])]
#[RouteKey('public_id')]
class LimitIncreaseRequest extends Model
{
    /** @use HasFactory<LimitIncreaseRequestFactory> */
    use HasFactory, HasPublicId, HasStates;

    public const int CUSTOMER_HOURS = 48;

    public const int BANK_HOURS = 48;

    public const int REMINDER_INTERVAL_HOURS = 12;

    public const int RETRY_AFTER_DAYS = 30;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'branch_id' => null,
        'source_type' => null,
        'source_id' => null,
        'shortfall_amount' => null,
        'reason_note' => null,
        'last_reminded_at' => null,
        'reminder_count' => 0,
        'customer_responded_at' => null,
        'bank_deadline_at' => null,
        'recommended_by_id' => null,
        'recommended_amount' => null,
        'recommendation_note' => null,
        'recommended_at' => null,
        'approved_amount' => null,
        'previous_ratio_bps' => null,
        'approved_ratio_bps' => null,
        'decided_by_id' => null,
        'decided_at' => null,
        'rejection_reason' => null,
        'rejection_note' => null,
        'expired_stage' => null,
        'closed_at' => null,
        'next_allowed_at' => null,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'requested_amount' => 'integer',
            'shortfall_amount' => 'integer',
            'recommended_amount' => 'integer',
            'approved_amount' => 'integer',
            'previous_ratio_bps' => 'integer',
            'approved_ratio_bps' => 'integer',
            'reminder_count' => 'integer',
            'reason' => LimitIncreaseReason::class,
            'rejection_reason' => LimitIncreaseRejectionReason::class,
            'expired_stage' => LimitIncreaseStage::class,
            'status' => LimitIncreaseStatus::class,
            'customer_deadline_at' => 'datetime',
            'last_reminded_at' => 'datetime',
            'customer_responded_at' => 'datetime',
            'bank_deadline_at' => 'datetime',
            'recommended_at' => 'datetime',
            'decided_at' => 'datetime',
            'closed_at' => 'datetime',
            'next_allowed_at' => 'datetime',
        ];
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
     * The customer's bank when the request was made: the one that decides it.
     *
     * @return BelongsTo<Bank, $this>
     */
    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recommendedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recommended_by_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by_id');
    }

    /**
     * The sale session or order that went over the limit (built by the Orders domain).
     *
     * @return MorphTo<Model, $this>
     */
    public function source(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * The manager's second approval of an officer's recommendation (B-4.2).
     *
     * @return MorphMany<ApprovalRequest, $this>
     */
    public function approvalRequests(): MorphMany
    {
        return $this->morphMany(ApprovalRequest::class, 'subject');
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->whereIn('status', LimitIncreaseStatus::openValues());
    }

    /**
     * By exact reference (any case) or part of the customer's name (MW-8.0, B-4.0 search).
     *
     * @param  Builder<self>  $query
     */
    public function scopeMatching(Builder $query, string $term): void
    {
        $query->where(fn (Builder $match) => $match
            ->where('reference', strtoupper($term))
            ->orWhereHas('customer', fn (Builder $customer) => $customer->where('name', 'like', '%'.addcslashes($term, '%_\\').'%')));
    }

    /**
     * The customer consented, so the bank holds or held the request; before that the bank never
     * sees it (B-4.0).
     */
    public function reachedBank(): bool
    {
        return $this->bank_deadline_at !== null;
    }

    public function requestedIncrease(): Lyd
    {
        return Lyd::ofDirham($this->requested_amount);
    }

    public function approvedIncrease(): ?Lyd
    {
        return $this->approved_amount === null ? null : Lyd::ofDirham($this->approved_amount);
    }

    public function recommendedIncrease(): ?Lyd
    {
        return $this->recommended_amount === null ? null : Lyd::ofDirham($this->recommended_amount);
    }

    /**
     * When the merchant (or the scheduler) may text the customer again: once every 12 hours.
     */
    public function nextReminderAt(): CarbonImmutable
    {
        return ($this->last_reminded_at ?? $this->created_at)->copy()->addHours(self::REMINDER_INTERVAL_HOURS);
    }

    /**
     * The deadline of whoever holds the request now, or null once it is closed.
     */
    public function currentDeadline(): ?CarbonImmutable
    {
        return match (true) {
            $this->status instanceof AwaitingCustomer => $this->customer_deadline_at,
            $this->status->isAtBank() => $this->bank_deadline_at,
            default => null,
        };
    }

    /**
     * Seconds left on the current deadline (zero once passed), for the SLA countdown (B-4.2).
     */
    public function secondsRemaining(CarbonInterface $now): ?int
    {
        $deadline = $this->currentDeadline();

        return $deadline === null ? null : max(0, (int) $now->diffInSeconds($deadline, false));
    }
}
