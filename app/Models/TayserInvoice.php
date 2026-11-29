<?php

declare(strict_types=1);

namespace App\Models;

use App\Data\Ledger\LedgerPeriod;
use App\Models\Concerns\HasPublicId;
use App\States\Billing\InvoiceStatus;
use App\States\Billing\Issued;
use App\States\Billing\Overdue;
use App\States\Billing\Paid;
use App\Support\Money\Lyd;
use Carbon\CarbonImmutable;
use Database\Factories\TayserInvoiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;
use Spatie\ModelStates\HasStates;

/**
 * Tayser's monthly share invoice to a merchant (INV-TS-YYYY-MM-####, rules.md §5, ADR 0002 §6):
 * the collected installments and cash sales of a Tripoli month, each share line rounded once.
 * `accrued_amount` is the full-precision sum it bills; the difference to `total_amount` is posted to
 * the rounding accounts. `paid_amount` is what payments allocated to it so far.
 *
 * @property int $id
 * @property string $public_id
 * @property string $reference
 * @property int $merchant_id
 * @property Carbon $period_start
 * @property int $sequence
 * @property int|null $rate_bps
 * @property int $installment_base_amount
 * @property int $installment_share_amount
 * @property int $cash_base_amount
 * @property int $cash_share_amount
 * @property int $accrued_amount
 * @property int $total_amount
 * @property int $paid_amount
 * @property InvoiceStatus $status
 * @property Carbon $issued_on
 * @property Carbon $due_on
 * @property Carbon|null $issued_at
 * @property Carbon|null $auto_debit_on
 * @property Carbon|null $auto_debit_attempted_at
 * @property int $reminder_count
 * @property Carbon|null $last_reminded_at
 * @property Carbon|null $suspension_suggested_at
 * @property Carbon|null $paid_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Merchant $merchant
 */
#[Fillable([])]
#[Hidden(['id', 'merchant_id', 'sequence', 'accrued_amount'])]
#[RouteKey('public_id')]
class TayserInvoice extends Model
{
    /** @use HasFactory<TayserInvoiceFactory> */
    use HasFactory, HasPublicId, HasStates;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'rate_bps' => null,
        'installment_base_amount' => 0,
        'installment_share_amount' => 0,
        'cash_base_amount' => 0,
        'cash_share_amount' => 0,
        'accrued_amount' => 0,
        'total_amount' => 0,
        'paid_amount' => 0,
        'issued_at' => null,
        'auto_debit_on' => null,
        'auto_debit_attempted_at' => null,
        'reminder_count' => 0,
        'last_reminded_at' => null,
        'suspension_suggested_at' => null,
        'paid_at' => null,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'sequence' => 'integer',
            'rate_bps' => 'integer',
            'installment_base_amount' => 'integer',
            'installment_share_amount' => 'integer',
            'cash_base_amount' => 'integer',
            'cash_share_amount' => 'integer',
            'accrued_amount' => 'integer',
            'total_amount' => 'integer',
            'paid_amount' => 'integer',
            'status' => InvoiceStatus::class,
            'issued_on' => 'date',
            'due_on' => 'date',
            'issued_at' => 'datetime',
            'auto_debit_on' => 'date',
            'auto_debit_attempted_at' => 'datetime',
            'reminder_count' => 'integer',
            'last_reminded_at' => 'datetime',
            'suspension_suggested_at' => 'datetime',
            'paid_at' => 'datetime',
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
     * The share accruals this invoice bills (each accrual is billed once).
     *
     * @return BelongsToMany<ShareAccrual, $this>
     */
    public function accruals(): BelongsToMany
    {
        return $this->belongsToMany(ShareAccrual::class, 'tayser_invoice_accruals')->withPivot('created_at');
    }

    /**
     * The payments that named this invoice (or were matched to it by finance).
     *
     * @return HasMany<MerchantPayment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(MerchantPayment::class);
    }

    /**
     * @return HasMany<MerchantPaymentAllocation, $this>
     */
    public function allocations(): HasMany
    {
        return $this->hasMany(MerchantPaymentAllocation::class);
    }

    /**
     * @return MorphMany<JournalEntry, $this>
     */
    public function journalEntries(): MorphMany
    {
        return $this->morphMany(JournalEntry::class, 'source');
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->whereIn('status', InvoiceStatus::openValues());
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeBilled(Builder $query): void
    {
        $query->whereIn('status', InvoiceStatus::billedValues());
    }

    /**
     * The first day of the billed Tripoli month.
     */
    public function period(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->period_start->toDateString(), LedgerPeriod::businessTimezone());
    }

    public function total(): Lyd
    {
        return Lyd::ofDirham($this->total_amount);
    }

    public function paid(): Lyd
    {
        return Lyd::ofDirham($this->paid_amount);
    }

    public function remaining(): Lyd
    {
        return Lyd::ofDirham($this->total_amount - $this->paid_amount);
    }

    public function isOpen(): bool
    {
        return $this->status instanceof Issued || $this->status instanceof Overdue;
    }

    public function isPaid(): bool
    {
        return $this->status instanceof Paid;
    }

    /**
     * Partly paid (A-7.0 «جزئية»): open with something already paid.
     */
    public function isPartiallyPaid(): bool
    {
        return $this->isOpen() && $this->paid_amount > 0;
    }
}
