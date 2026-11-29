<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Billing\AutoDebitMandateStatus;
use App\Enums\Governance\CashPurchaseMode;
use App\Enums\Organizations\MerchantStatus;
use App\Enums\Plans\PlanDuration;
use App\Models\Concerns\HasDriversAndRatings;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\IsOrganization;
use App\Models\Contracts\Organization;
use App\Support\Money\Lyd;
use App\Support\Money\Rate;
use Database\Factories\MerchantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Casts\AsEnumCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * A store selling on installments. `rate_bps` is Tayser's percentage p (ADR 0002).
 *
 * @property int $id
 * @property string $public_id
 * @property string $legal_name
 * @property string $trade_name
 * @property int $rate_bps
 * @property bool $is_cash_enabled
 * @property MerchantStatus $status
 * @property string|null $suspension_reason
 * @property Carbon|null $installment_selling_suspended_at
 * @property Collection<int, PlanDuration>|null $offered_plan_months
 * @property int|null $min_installment_amount
 * @property int|null $max_installment_amount
 * @property string|null $cr_number
 * @property string|null $activity
 * @property string|null $city
 * @property bool $offers_pickup
 * @property bool $offers_delivery
 * @property Carbon|null $agreement_accepted_at
 * @property Carbon|null $suspended_at
 * @property int $ratings_count
 * @property int $ratings_stars_total
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Fillable([
    'legal_name', 'trade_name', 'rate_bps', 'is_cash_enabled', 'status', 'suspension_reason',
    'installment_selling_suspended_at', 'offered_plan_months', 'min_installment_amount', 'max_installment_amount',
    'cr_number', 'activity', 'city', 'offers_pickup', 'offers_delivery',
])]
#[RouteKey('public_id')]
class Merchant extends Model implements Organization
{
    /** @use HasFactory<MerchantFactory> */
    use HasDriversAndRatings, HasFactory, HasPublicId, IsOrganization;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_cash_enabled' => false,
        'status' => 'pending_activation',
        'suspension_reason' => null,
        'installment_selling_suspended_at' => null,
        'offered_plan_months' => null,
        'min_installment_amount' => null,
        'max_installment_amount' => null,
        'cr_number' => null,
        'activity' => null,
        'city' => null,
        'offers_pickup' => true,
        'offers_delivery' => false,
        'agreement_accepted_at' => null,
        'suspended_at' => null,
        'ratings_count' => 0,
        'ratings_stars_total' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rate_bps' => 'integer',
            'is_cash_enabled' => 'boolean',
            'status' => MerchantStatus::class,
            'installment_selling_suspended_at' => 'datetime',
            'offered_plan_months' => AsEnumCollection::of(PlanDuration::class),
            'min_installment_amount' => 'integer',
            'max_installment_amount' => 'integer',
            'offers_pickup' => 'boolean',
            'offers_delivery' => 'boolean',
            'agreement_accepted_at' => 'datetime',
            'suspended_at' => 'datetime',
        ];
    }

    public function displayName(): string
    {
        return $this->trade_name;
    }

    /**
     * @return HasMany<Branch, $this>
     */
    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }

    /**
     * Tayser's share earned on this merchant's transferred installments and cash sales.
     *
     * @return HasMany<ShareAccrual, $this>
     */
    public function shareAccruals(): HasMany
    {
        return $this->hasMany(ShareAccrual::class);
    }

    /**
     * Tayser's monthly share invoices (MW-7.0).
     *
     * @return HasMany<TayserInvoice, $this>
     */
    public function tayserInvoices(): HasMany
    {
        return $this->hasMany(TayserInvoice::class);
    }

    /**
     * Payments of Tayser's share, verified or waiting (MW-7.3).
     *
     * @return HasMany<MerchantPayment, $this>
     */
    public function merchantPayments(): HasMany
    {
        return $this->hasMany(MerchantPayment::class);
    }

    /**
     * @return HasMany<AutoDebitMandate, $this>
     */
    public function autoDebitMandates(): HasMany
    {
        return $this->hasMany(AutoDebitMandate::class);
    }

    /**
     * The mandate the auto-debit runs on (at most one active).
     *
     * @return HasOne<AutoDebitMandate, $this>
     */
    public function activeAutoDebitMandate(): HasOne
    {
        return $this->hasOne(AutoDebitMandate::class)->where('status', AutoDebitMandateStatus::Active);
    }

    /**
     * @return HasMany<Product, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /**
     * @return HasMany<Bundle, $this>
     */
    public function bundles(): HasMany
    {
        return $this->hasMany(Bundle::class);
    }

    /**
     * @return HasMany<ProductImport, $this>
     */
    public function productImports(): HasMany
    {
        return $this->hasMany(ProductImport::class);
    }

    /**
     * The application this store was created from.
     *
     * @return HasOne<MerchantApplication, $this>
     */
    public function application(): HasOne
    {
        return $this->hasOne(MerchantApplication::class);
    }

    /**
     * @return HasMany<TransferAccount, $this>
     */
    public function transferAccounts(): HasMany
    {
        return $this->hasMany(TransferAccount::class);
    }

    /**
     * The account transfers currently go to (at most one).
     *
     * @return HasOne<TransferAccount, $this>
     */
    public function activeTransferAccount(): HasOne
    {
        return $this->hasOne(TransferAccount::class)->where('is_active', true);
    }

    /**
     * @return HasMany<AccountChangeRequest, $this>
     */
    public function accountChangeRequests(): HasMany
    {
        return $this->hasMany(AccountChangeRequest::class);
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * @return HasMany<InstallmentPlan, $this>
     */
    public function installmentPlans(): HasMany
    {
        return $this->hasMany(InstallmentPlan::class);
    }

    /**
     * The banks' monthly transfers of deducted installments (MW-6.3).
     *
     * @return HasMany<MerchantTransfer, $this>
     */
    public function merchantTransfers(): HasMany
    {
        return $this->hasMany(MerchantTransfer::class);
    }

    public function rate(): Rate
    {
        return Rate::ofBasisPoints($this->rate_bps);
    }

    /**
     * The plan lengths this merchant offers; all of 3/6/12 until it chooses (R2.5).
     *
     * @return list<PlanDuration>
     */
    public function offeredPlanDurations(): array
    {
        return $this->offered_plan_months === null ? PlanDuration::cases() : array_values($this->offered_plan_months->all());
    }

    public function minInstallment(): ?Lyd
    {
        return $this->min_installment_amount === null ? null : Lyd::ofDirham($this->min_installment_amount);
    }

    public function maxInstallment(): ?Lyd
    {
        return $this->max_installment_amount === null ? null : Lyd::ofDirham($this->max_installment_amount);
    }

    public function isActive(): bool
    {
        return $this->status === MerchantStatus::Active;
    }

    /**
     * Whether customers may buy from this merchant in cash under the global switch (R6.2).
     */
    public function acceptsCash(CashPurchaseMode $mode): bool
    {
        return match ($mode) {
            CashPurchaseMode::Off => false,
            CashPurchaseMode::All => true,
            CashPurchaseMode::SelectedMerchants => $this->is_cash_enabled,
        };
    }

    public function sellsOnInstallments(): bool
    {
        return $this->installment_selling_suspended_at === null;
    }

    /**
     * Limit increases asked for by this store (MW8, B-4).
     *
     * @return HasMany<LimitIncreaseRequest, $this>
     */
    public function limitIncreaseRequests(): HasMany
    {
        return $this->hasMany(LimitIncreaseRequest::class);
    }
}
