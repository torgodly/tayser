<?php

declare(strict_types=1);

namespace App\Models;

use App\Data\Plans\InstallmentListFilter;
use App\Enums\Deductions\DeductionMethod;
use App\Enums\Orders\OrderItemStatus;
use App\Models\Concerns\HasPublicId;
use App\Models\Contracts\CollectedInstallment;
use App\States\Plans\InstallmentStatus\InstallmentStatus;
use App\States\Plans\InstallmentStatus\PendingBankConfirmation;
use App\States\Plans\InstallmentStatus\Retrying;
use App\Support\Database\ContainsText;
use App\Support\Deductions\DeductionCalendar;
use App\Support\Money\Lyd;
use Database\Factories\InstallmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Spatie\ModelStates\HasStates;

/**
 * One month of a plan (docs/domain.md §5), referenced `INS-10482-02` (B-5.0: the order number and
 * the sequence). A month that fails after the retry ends `moved_to_end`, and its replacement is a
 * new installment after the plan's last one (`moved_from`), so each month keeps its own history.
 * As a share-accrual source it traces the collected amount to its order line for the store's
 * profit and loss (MW-7.4): an order with several accepted lines is not traced to one of them.
 *
 * @property int $id
 * @property string $public_id
 * @property string $reference
 * @property int $installment_plan_id
 * @property int $sequence
 * @property Carbon $due_month
 * @property Carbon $original_due_month
 * @property int $amount
 * @property InstallmentStatus $status
 * @property int $attempts
 * @property int|null $moved_from_id
 * @property DeductionMethod|null $deduction_method
 * @property string|null $receipt_reference
 * @property Carbon|null $deducted_at
 * @property Carbon|null $failed_at
 * @property int|null $merchant_transfer_id
 * @property Carbon|null $transferred_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read InstallmentPlan $plan
 */
#[Fillable(['reference', 'sequence', 'due_month', 'original_due_month', 'amount'])]
#[Hidden(['id', 'installment_plan_id', 'moved_from_id', 'merchant_transfer_id'])]
#[RouteKey('public_id')]
class Installment extends Model implements CollectedInstallment
{
    /** @use HasFactory<InstallmentFactory> */
    use HasFactory, HasPublicId, HasStates;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'attempts' => 0,
        'moved_from_id' => null,
        'deduction_method' => null,
        'receipt_reference' => null,
        'deducted_at' => null,
        'failed_at' => null,
        'merchant_transfer_id' => null,
        'transferred_at' => null,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sequence' => 'integer',
            'due_month' => 'date',
            'original_due_month' => 'date',
            'amount' => 'integer',
            'status' => InstallmentStatus::class,
            'attempts' => 'integer',
            'deduction_method' => DeductionMethod::class,
            'deducted_at' => 'datetime',
            'failed_at' => 'datetime',
            'transferred_at' => 'datetime',
        ];
    }

    /**
     * `INS-10482-02` for the second installment of order TS-10482.
     */
    public static function referenceFor(string $planReference, int $sequence): string
    {
        return sprintf('INS-%s-%02d', preg_replace('/^TS-/', '', $planReference), $sequence);
    }

    /**
     * The reference of another installment of the same plan, e.g. the one added at its end.
     */
    public function siblingReference(int $sequence): string
    {
        return sprintf('%s-%02d', substr($this->reference, 0, (int) strrpos($this->reference, '-')), $sequence);
    }

    /**
     * @return BelongsTo<InstallmentPlan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(InstallmentPlan::class, 'installment_plan_id');
    }

    /**
     * @return BelongsTo<self, $this>
     */
    public function movedFrom(): BelongsTo
    {
        return $this->belongsTo(self::class, 'moved_from_id');
    }

    /**
     * @return HasOne<self, $this>
     */
    public function movedTo(): HasOne
    {
        return $this->hasOne(self::class, 'moved_from_id');
    }

    /**
     * @return HasMany<DeductionAttempt, $this>
     */
    public function deductionAttempts(): HasMany
    {
        return $this->hasMany(DeductionAttempt::class);
    }

    /**
     * @return BelongsTo<MerchantTransfer, $this>
     */
    public function merchantTransfer(): BelongsTo
    {
        return $this->belongsTo(MerchantTransfer::class);
    }

    /**
     * Installments of plans the bank deducts.
     *
     * @param  Builder<self>  $query
     */
    public function scopeOfBank(Builder $query, Bank $bank): void
    {
        $query->whereHas('plan', fn (Builder $plan) => $plan->whereBelongsTo($bank));
    }

    /**
     * Installments of the merchant's plans.
     *
     * @param  Builder<self>  $query
     */
    public function scopeOfMerchant(Builder $query, Merchant $merchant): void
    {
        $query->whereHas('plan', fn (Builder $plan) => $plan->whereBelongsTo($merchant));
    }

    /**
     * The merchant's installments of the filter's month (MW-6.0), of the staff member's branch when they are bound to one,
     * then of the chosen branch and pickup or delivery.
     *
     * @param  Builder<self>  $query
     */
    public function scopeOfMerchantMonth(Builder $query, Merchant $merchant, InstallmentListFilter $filter, ?int $staffBranchId): void
    {
        $query->whereDate('due_month', DeductionCalendar::month($filter->month)->toDateString())
            ->whereHas('plan', fn (Builder $plan) => $plan->whereBelongsTo($merchant)
                ->whereHas('order', fn (Builder $order) => $order
                    ->when($staffBranchId !== null, fn (Builder $scoped) => $scoped->where('branch_id', $staffBranchId))
                    ->when($filter->branch !== null, fn (Builder $scoped) => $scoped->whereBelongsTo($filter->branch))
                    ->when($filter->fulfilment !== null, fn (Builder $scoped) => $scoped->where('fulfilment', $filter->fulfilment))));
    }

    /**
     * Installments whose order number or customer name contains the search (none when it is blank).
     *
     * @param  Builder<self>  $query
     */
    public function scopeMatching(Builder $query, ?string $search): void
    {
        $term = trim((string) $search);

        $query->when($term !== '', fn (Builder $matched) => $matched->whereHas('plan', fn (Builder $plan) => $plan
            ->where(fn (Builder $match) => $match
                ->whereHas('order', fn (Builder $order) => ContainsText::where($order, 'reference', $term))
                ->orWhereHas('customer', fn (Builder $customer) => ContainsText::where($customer, 'name', $term)))));
    }

    public function amount(): Lyd
    {
        return Lyd::ofDirham($this->amount);
    }

    /**
     * The first attempt failed and the retry has not been answered: waiting for the retry day, or
     * in the retry file at a manual bank (B-5.3 «محاولة ثانية»).
     */
    public function awaitsRetry(): bool
    {
        return $this->status instanceof Retrying || ($this->status instanceof PendingBankConfirmation && $this->attempts > 0);
    }

    /**
     * A replacement of an earlier failed month: deducting it clears those arrears (ADR 0006 §2).
     */
    public function recoversArrears(): bool
    {
        return $this->moved_from_id !== null;
    }

    public static function orderItemPath(): string
    {
        return 'plan.order.items';
    }

    /**
     * The order line this installment collects: the order's only accepted line, or null when the
     * order kept several (its installment spans them all).
     */
    public function collectedOrderItem(): ?OrderItem
    {
        $lines = $this->plan->order->items->filter(fn (OrderItem $item): bool => $item->status !== OrderItemStatus::Rejected);

        return $lines->count() === 1 ? $lines->first() : null;
    }
}
