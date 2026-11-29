<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Ledger\SaleType;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\IsAppendOnly;
use App\Support\Database\AppendOnlyBuilder;
use App\Support\Money\Lyd;
use Database\Factories\ShareAccrualFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * Tayser's share earned on one transferred installment or one delivered cash sale (ADR 0002 §6),
 * at full dirham precision. Append-only: one accrual per source; a reversal is a separate mark.
 *
 * @property int $id
 * @property string $public_id
 * @property int $merchant_id
 * @property string $source_type
 * @property int $source_id
 * @property SaleType $sale_type
 * @property int $base_amount
 * @property int $rate_bps
 * @property int $share_amount
 * @property Carbon $accrued_at
 * @property Carbon $accrued_on
 * @property Carbon $created_at
 * @property-read Merchant $merchant
 */
#[Fillable(['sale_type', 'base_amount', 'rate_bps', 'share_amount', 'accrued_at', 'accrued_on'])]
#[RouteKey('public_id')]
#[UseEloquentBuilder(AppendOnlyBuilder::class)]
class ShareAccrual extends Model
{
    /** @use HasFactory<ShareAccrualFactory> */
    use HasFactory, HasPublicId, IsAppendOnly;

    public const null UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sale_type' => SaleType::class,
            'base_amount' => 'integer',
            'rate_bps' => 'integer',
            'share_amount' => 'integer',
            'accrued_at' => 'datetime',
            'accrued_on' => 'date',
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
     * The transferred installment or the delivered cash order.
     *
     * @return MorphTo<Model, $this>
     */
    public function source(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return MorphMany<JournalEntry, $this>
     */
    public function journalEntries(): MorphMany
    {
        return $this->morphMany(JournalEntry::class, 'source');
    }

    /**
     * Set once the share was reversed (ReverseShareAccrual); a reversed accrual is never billed.
     *
     * @return HasOne<ShareAccrualReversal, $this>
     */
    public function reversal(): HasOne
    {
        return $this->hasOne(ShareAccrualReversal::class);
    }

    /**
     * The share invoice that billed this accrual (at most one).
     *
     * @return BelongsToMany<TayserInvoice, $this>
     */
    public function invoices(): BelongsToMany
    {
        return $this->belongsToMany(TayserInvoice::class, 'tayser_invoice_accruals')->withPivot('created_at');
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeNotInvoiced(Builder $query): void
    {
        $query->whereDoesntHave('invoices');
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeNotReversed(Builder $query): void
    {
        $query->whereDoesntHave('reversal');
    }

    public function isReversed(): bool
    {
        return $this->reversal()->exists();
    }

    public function base(): Lyd
    {
        return Lyd::ofDirham($this->base_amount);
    }

    public function share(): Lyd
    {
        return Lyd::ofDirham($this->share_amount);
    }
}
