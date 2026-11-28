<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Governance\ApprovalStatus;
use App\Enums\Governance\ApprovalType;
use App\Models\Concerns\HasPublicId;
use App\Support\Governance\ApprovalPayload;
use Carbon\CarbonInterface;
use Database\Factories\ApprovalRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * A maker-checker request: one person proposes a change, a different person decides it (ADR 0003 §1).
 *
 * @property int $id
 * @property string $public_id
 * @property string $organization_type
 * @property int $organization_id
 * @property string $approver_organization_type
 * @property int $approver_organization_id
 * @property ApprovalType $type
 * @property string|null $subject_type
 * @property int|null $subject_id
 * @property array<string, mixed> $payload
 * @property array<string, mixed> $current_values
 * @property int $requested_by_id
 * @property string $reason
 * @property ApprovalStatus $status
 * @property int|null $decided_by_id
 * @property Carbon|null $decided_at
 * @property string|null $decision_note
 * @property Carbon $expires_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Merchant|Bank|TayserOrganization $organization
 * @property-read Merchant|Bank|TayserOrganization $approverOrganization
 */
#[Fillable(['type', 'payload', 'current_values', 'reason', 'status', 'decided_at', 'decision_note', 'expires_at'])]
#[RouteKey('public_id')]
class ApprovalRequest extends Model
{
    /** @use HasFactory<ApprovalRequestFactory> */
    use HasFactory, HasPublicId;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'subject_type' => null,
        'subject_id' => null,
        'status' => 'pending',
        'decided_by_id' => null,
        'decided_at' => null,
        'decision_note' => null,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ApprovalType::class,
            'status' => ApprovalStatus::class,
            'payload' => 'array',
            'current_values' => 'array',
            'decided_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    /**
     * @return MorphTo<Merchant|Bank|TayserOrganization, $this>
     */
    public function organization(): MorphTo
    {
        /** @var MorphTo<Merchant|Bank|TayserOrganization, $this> */
        return $this->morphTo();
    }

    /**
     * The organization whose staff decide the request (may differ from the requester's).
     *
     * @return MorphTo<Merchant|Bank|TayserOrganization, $this>
     */
    public function approverOrganization(): MorphTo
    {
        /** @var MorphTo<Merchant|Bank|TayserOrganization, $this> */
        return $this->morphTo(__FUNCTION__, 'approver_organization_type', 'approver_organization_id');
    }

    /**
     * The record the change is about, when the type has one (none for platform settings).
     *
     * @return MorphTo<Model, $this>
     */
    public function subject(): MorphTo
    {
        return $this->morphTo();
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
    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by_id');
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopePending(Builder $query): void
    {
        $query->where('status', ApprovalStatus::Pending);
    }

    public function isPending(): bool
    {
        return $this->status === ApprovalStatus::Pending;
    }

    public function hasExpired(CarbonInterface $now): bool
    {
        return ! $this->expires_at->isAfter($now);
    }

    public function proposedChange(): ApprovalPayload
    {
        return $this->type->payloadFrom($this->payload);
    }
}
