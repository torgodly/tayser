<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Billing\PaymentMethod;
use App\Models\Concerns\HasPublicId;
use App\States\Billing\PaymentStatus;
use App\States\Billing\Verified;
use App\Support\Money\Lyd;
use Database\Factories\MerchantPaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\ModelStates\HasStates;

/**
 * A merchant's payment of Tayser's share (rules.md R5.5, MW-7.2, A-7.1/7.2). It counts once
 * verified and applied: applying posts it to both books and allocates it to the oldest open
 * invoices; what no invoice needs yet stays as the merchant's credit. A payment without an invoice
 * waits unapplied until finance matches it (GS8-05). The receipt is kept privately.
 *
 * @property int $id
 * @property string $public_id
 * @property int $merchant_id
 * @property int|null $tayser_invoice_id
 * @property int $amount
 * @property int $allocated_amount
 * @property PaymentMethod $method
 * @property string|null $reference
 * @property Carbon $paid_on
 * @property PaymentStatus $status
 * @property int|null $submitted_by_id
 * @property int|null $recorded_by_id
 * @property Carbon|null $verify_by
 * @property Carbon|null $verified_at
 * @property Carbon|null $not_found_at
 * @property string|null $not_found_note
 * @property Carbon|null $applied_at
 * @property int|null $applied_by_id
 * @property string|null $idempotency_key
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Merchant $merchant
 * @property-read TayserInvoice|null $invoice
 */
#[Fillable(['amount', 'method', 'reference', 'paid_on', 'idempotency_key'])]
#[Hidden(['id', 'merchant_id', 'tayser_invoice_id', 'submitted_by_id', 'recorded_by_id', 'applied_by_id', 'idempotency_key'])]
#[RouteKey('public_id')]
class MerchantPayment extends Model implements HasMedia
{
    /** @use HasFactory<MerchantPaymentFactory> */
    use HasFactory, HasPublicId, HasStates, InteractsWithMedia;

    public const string RECEIPT = 'receipt';

    /** @var list<string> */
    public const array RECEIPT_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];

    public const int RECEIPT_MAX_KILOBYTES = 10_240;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'tayser_invoice_id' => null,
        'allocated_amount' => 0,
        'reference' => null,
        'submitted_by_id' => null,
        'recorded_by_id' => null,
        'verify_by' => null,
        'verified_at' => null,
        'not_found_at' => null,
        'not_found_note' => null,
        'applied_at' => null,
        'applied_by_id' => null,
        'idempotency_key' => null,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'allocated_amount' => 'integer',
            'method' => PaymentMethod::class,
            'paid_on' => 'date',
            'status' => PaymentStatus::class,
            'verify_by' => 'datetime',
            'verified_at' => 'datetime',
            'not_found_at' => 'datetime',
            'applied_at' => 'datetime',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::RECEIPT)->useDisk('local')->singleFile()->acceptsMimeTypes(self::RECEIPT_MIME_TYPES);
    }

    /**
     * @return BelongsTo<Merchant, $this>
     */
    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    /**
     * The invoice the payment names (or finance matched it to); allocation still runs oldest first.
     *
     * @return BelongsTo<TayserInvoice, $this>
     */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(TayserInvoice::class, 'tayser_invoice_id');
    }

    /**
     * @return HasMany<MerchantPaymentAllocation, $this>
     */
    public function allocations(): HasMany
    {
        return $this->hasMany(MerchantPaymentAllocation::class);
    }

    /**
     * The owner who reported it («دفعت»).
     *
     * @return BelongsTo<User, $this>
     */
    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by_id');
    }

    /**
     * The finance user who recorded or verified it.
     *
     * @return BelongsTo<User, $this>
     */
    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function appliedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'applied_by_id');
    }

    /**
     * @return MorphMany<JournalEntry, $this>
     */
    public function journalEntries(): MorphMany
    {
        return $this->morphMany(JournalEntry::class, 'source');
    }

    /**
     * Verified but not yet applied: no invoice was named, so finance matches it (A-7.2).
     *
     * @param  Builder<self>  $query
     */
    public function scopeUnapplied(Builder $query): void
    {
        $query->where('status', Verified::$name)->whereNull('applied_at');
    }

    /**
     * Applied with part of the amount still free for invoices issued later.
     *
     * @param  Builder<self>  $query
     */
    public function scopeWithCredit(Builder $query): void
    {
        $query->whereNotNull('applied_at')->whereColumn('allocated_amount', '<', 'amount');
    }

    public function amount(): Lyd
    {
        return Lyd::ofDirham($this->amount);
    }

    public function unallocated(): Lyd
    {
        return Lyd::ofDirham($this->amount - $this->allocated_amount);
    }

    public function isApplied(): bool
    {
        return $this->applied_at !== null;
    }

    public function hasReceipt(): bool
    {
        return $this->getMedia(self::RECEIPT)->isNotEmpty();
    }

    public function isVerified(): bool
    {
        return $this->status instanceof Verified;
    }
}
