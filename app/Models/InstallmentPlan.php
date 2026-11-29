<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use App\States\Plans\InstallmentPlanStatus\Active;
use App\States\Plans\InstallmentPlanStatus\InstallmentPlanStatus;
use App\Support\Money\Lyd;
use Database\Factories\InstallmentPlanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Spatie\ModelStates\HasStates;

/**
 * A delivered installment order's plan (docs/domain.md §5, §8.4): the order's snapshot schedule,
 * starting on the bank's first deduction day after delivery (R3.5), collected by the customer's
 * bank and paid to the merchant. It grows by a month for each month that fails (R4.3).
 *
 * @property int $id
 * @property string $public_id
 * @property int $order_id
 * @property int $customer_id
 * @property int $merchant_id
 * @property int $bank_id
 * @property int $months
 * @property int $monthly_amount
 * @property int $total_amount
 * @property int $rate_bps
 * @property Carbon $starts_on
 * @property Carbon $ends_on
 * @property InstallmentPlanStatus $status
 * @property Carbon|null $first_sent_to_bank_at
 * @property Carbon|null $completed_at
 * @property Carbon|null $cancelled_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Order $order
 * @property-read Customer $customer
 * @property-read Merchant $merchant
 * @property-read Bank $bank
 */
#[Fillable(['months', 'monthly_amount', 'total_amount', 'rate_bps', 'starts_on', 'ends_on'])]
#[Hidden(['id', 'order_id', 'customer_id', 'merchant_id', 'bank_id', 'rate_bps'])]
#[RouteKey('public_id')]
class InstallmentPlan extends Model
{
    /** @use HasFactory<InstallmentPlanFactory> */
    use HasFactory, HasPublicId, HasStates;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'first_sent_to_bank_at' => null,
        'completed_at' => null,
        'cancelled_at' => null,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'months' => 'integer',
            'monthly_amount' => 'integer',
            'total_amount' => 'integer',
            'rate_bps' => 'integer',
            'starts_on' => 'date',
            'ends_on' => 'date',
            'status' => InstallmentPlanStatus::class,
            'first_sent_to_bank_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return BelongsTo<Merchant, $this>
     */
    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    /**
     * @return BelongsTo<Bank, $this>
     */
    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class);
    }

    /**
     * @return HasMany<Installment, $this>
     */
    public function installments(): HasMany
    {
        return $this->hasMany(Installment::class);
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->whereState('status', Active::class);
    }

    public function isActive(): bool
    {
        return $this->status instanceof Active;
    }

    public function monthlyAmount(): Lyd
    {
        return Lyd::ofDirham($this->monthly_amount);
    }

    public function total(): Lyd
    {
        return Lyd::ofDirham($this->total_amount);
    }

    /**
     * The plan's reference in every portal: its order's (`TS-10482`, B-5.0).
     */
    public function reference(): string
    {
        return $this->order->reference ?? "PLAN-{$this->id}";
    }
}
