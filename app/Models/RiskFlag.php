<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Risk\RiskFlagStatus;
use App\Enums\Risk\RiskFlagType;
use App\Models\Concerns\HasPublicId;
use Database\Factories\RiskFlagFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

/**
 * A customer flag (docs/domain.md §2, A-2.1, A-8.0). Minimal until the Risk domain: the Deductions
 * domain raises `three_failures`, which blocks new installment purchases; operations ask to lift it
 * and risk approves (GS7-04). Asking stores `lift_requested`; a rejected or withdrawn request sets
 * it back to `active` (the approval engine's hooks), and the flag blocks purchases until `lifted`.
 *
 * @property int $id
 * @property string $public_id
 * @property int $customer_id
 * @property RiskFlagType $type
 * @property RiskFlagStatus $status
 * @property int $failure_count
 * @property Carbon $raised_at
 * @property int|null $lifted_by_id
 * @property Carbon|null $lifted_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Customer $customer
 */
#[Fillable(['type', 'failure_count', 'raised_at'])]
#[Hidden(['id', 'customer_id', 'lifted_by_id'])]
#[RouteKey('public_id')]
class RiskFlag extends Model
{
    /** @use HasFactory<RiskFlagFactory> */
    use HasFactory, HasPublicId;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'active',
        'failure_count' => 0,
        'lifted_by_id' => null,
        'lifted_at' => null,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => RiskFlagType::class,
            'status' => RiskFlagStatus::class,
            'failure_count' => 'integer',
            'raised_at' => 'datetime',
            'lifted_at' => 'datetime',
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
     * @return BelongsTo<User, $this>
     */
    public function liftedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lifted_by_id');
    }

    /**
     * Lift requests (second approvals) about this flag.
     *
     * @return MorphMany<ApprovalRequest, $this>
     */
    public function approvalRequests(): MorphMany
    {
        return $this->morphMany(ApprovalRequest::class, 'subject');
    }

    /**
     * Flags not lifted yet (active, or waiting for the lift approval): they keep blocking.
     *
     * @param  Builder<self>  $query
     */
    public function scopeRaised(Builder $query): void
    {
        $query->where('status', '!=', RiskFlagStatus::Lifted);
    }

    public function isActive(): bool
    {
        return $this->status === RiskFlagStatus::Active;
    }

    public function isLiftRequested(): bool
    {
        return $this->status === RiskFlagStatus::LiftRequested;
    }

    /**
     * What the portals show (A-2.1 «بانتظار الموافقة الثانية» while a lift approval waits).
     */
    public function displayStatus(): RiskFlagStatus
    {
        return $this->status;
    }
}
