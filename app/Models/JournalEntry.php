<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Ledger\LedgerEventType;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\IsAppendOnly;
use App\Support\Database\AppendOnlyBuilder;
use Database\Factories\JournalEntryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * One balanced, immutable posting in a book (ADR 0002 §8). Model events, the append-only
 * builder and database triggers refuse every update and delete; corrections are reversals.
 *
 * @property int $id
 * @property string $public_id
 * @property string $book_type
 * @property int $book_id
 * @property LedgerEventType $event_type
 * @property string $source_type
 * @property int $source_id
 * @property string $idempotency_key
 * @property int|null $reversal_of_id
 * @property string $memo
 * @property Carbon $posted_at
 * @property int|null $posted_by_id
 * @property Carbon $created_at
 * @property-read Merchant|Bank|TayserOrganization $book
 */
#[Fillable(['event_type', 'idempotency_key', 'memo', 'posted_at'])]
#[RouteKey('public_id')]
#[UseEloquentBuilder(AppendOnlyBuilder::class)]
class JournalEntry extends Model
{
    /** @use HasFactory<JournalEntryFactory> */
    use HasFactory, HasPublicId, IsAppendOnly;

    public const null UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'event_type' => LedgerEventType::class,
            'posted_at' => 'datetime',
        ];
    }

    /**
     * @return MorphTo<Merchant|Bank|TayserOrganization, $this>
     */
    public function book(): MorphTo
    {
        /** @var MorphTo<Merchant|Bank|TayserOrganization, $this> */
        return $this->morphTo();
    }

    /**
     * The business record that caused the posting (an installment, an order, a payment...).
     *
     * @return MorphTo<Model, $this>
     */
    public function source(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return HasMany<JournalLine, $this>
     */
    public function lines(): HasMany
    {
        return $this->hasMany(JournalLine::class);
    }

    /**
     * @return BelongsTo<self, $this>
     */
    public function reversalOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reversal_of_id');
    }

    /**
     * @return HasOne<self, $this>
     */
    public function reversal(): HasOne
    {
        return $this->hasOne(self::class, 'reversal_of_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function postedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by_id');
    }

    /**
     * The voucher number shown to people, e.g. `JV-2026-001142` (B-8.0).
     */
    public function reference(): string
    {
        return sprintf('JV-%s-%06d', $this->posted_at->format('Y'), $this->id);
    }
}
