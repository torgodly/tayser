<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\IsAppendOnly;
use App\Support\Database\AppendOnlyBuilder;
use Database\Factories\LedgerAdjustmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * A manual adjustment (قيد تسوية) waiting for, or past, its second approval (ADR 0003 §1). It is the
 * approval request's subject, so several can wait at once, and the source of the posted entry.
 *
 * @property int $id
 * @property string $public_id
 * @property string $book_type
 * @property int $book_id
 * @property string|null $reference
 * @property int $requested_by_id
 * @property Carbon $created_at
 * @property-read Merchant|Bank|TayserOrganization $book
 */
#[Fillable(['reference'])]
#[RouteKey('public_id')]
#[UseEloquentBuilder(AppendOnlyBuilder::class)]
class LedgerAdjustment extends Model
{
    /** @use HasFactory<LedgerAdjustmentFactory> */
    use HasFactory, HasPublicId, IsAppendOnly;

    public const null UPDATED_AT = null;

    /**
     * @return MorphTo<Merchant|Bank|TayserOrganization, $this>
     */
    public function book(): MorphTo
    {
        /** @var MorphTo<Merchant|Bank|TayserOrganization, $this> */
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
     * @return MorphOne<ApprovalRequest, $this>
     */
    public function approvalRequest(): MorphOne
    {
        return $this->morphOne(ApprovalRequest::class, 'subject');
    }

    /**
     * @return MorphMany<JournalEntry, $this>
     */
    public function journalEntries(): MorphMany
    {
        return $this->morphMany(JournalEntry::class, 'source');
    }
}
