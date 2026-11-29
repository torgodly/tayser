<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Organizations\BankIntegrationMode;
use App\Enums\Organizations\BankLimitPolicy;
use App\Enums\Organizations\BankStatus;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\IsOrganization;
use App\Models\Contracts\Organization;
use App\States\Deductions\Approved;
use App\States\Deductions\Closed;
use Database\Factories\BankFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A partner bank: approves customers, deducts installments from salaries and pays merchants.
 *
 * @property int $id
 * @property string $public_id
 * @property string $name
 * @property string $code
 * @property BankIntegrationMode $integration_mode
 * @property int $deduction_day
 * @property int $retry_day
 * @property int $transfer_day
 * @property BankLimitPolicy $limit_policy
 * @property int $base_ratio_bps
 * @property int $officer_limit_ratio_bps
 * @property BankStatus $status
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Fillable([
    'name', 'code', 'integration_mode', 'deduction_day', 'retry_day', 'transfer_day', 'limit_policy',
    'base_ratio_bps', 'officer_limit_ratio_bps', 'status',
])]
#[RouteKey('public_id')]
class Bank extends Model implements Organization
{
    /** @use HasFactory<BankFactory> */
    use HasFactory, HasPublicId, IsOrganization;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'integration_mode' => 'manual',
        'deduction_day' => 25,
        'retry_day' => 28,
        'transfer_day' => 1,
        'limit_policy' => 'fixed_ratio',
        'base_ratio_bps' => 3300,
        'officer_limit_ratio_bps' => 5000,
        'status' => 'active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'integration_mode' => BankIntegrationMode::class,
            'limit_policy' => BankLimitPolicy::class,
            'status' => BankStatus::class,
            'deduction_day' => 'integer',
            'retry_day' => 'integer',
            'transfer_day' => 'integer',
            'base_ratio_bps' => 'integer',
            'officer_limit_ratio_bps' => 'integer',
        ];
    }

    public function displayName(): string
    {
        return $this->name;
    }

    /**
     * @return HasMany<Customer, $this>
     */
    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    /**
     * The bank's own customer file that activation requests are matched against.
     *
     * @return HasMany<BankCustomerRecord, $this>
     */
    public function customerRecords(): HasMany
    {
        return $this->hasMany(BankCustomerRecord::class);
    }

    /**
     * @return HasMany<ActivationRequest, $this>
     */
    public function activationRequests(): HasMany
    {
        return $this->hasMany(ActivationRequest::class);
    }

    /**
     * Limit increases asked for of this bank's customers (MW8, B-4).
     *
     * @return HasMany<LimitIncreaseRequest, $this>
     */
    public function limitIncreaseRequests(): HasMany
    {
        return $this->hasMany(LimitIncreaseRequest::class);
    }

    /**
     * Merchant accounts held at this bank, whose beneficiary it confirms (B-6.2).
     *
     * @return HasMany<TransferAccount, $this>
     */
    public function transferAccounts(): HasMany
    {
        return $this->hasMany(TransferAccount::class);
    }

    /**
     * @return HasMany<AccountChangeRequest, $this>
     */
    public function accountChangeRequests(): HasMany
    {
        return $this->hasMany(AccountChangeRequest::class);
    }

    /**
     * Plans whose installments this bank deducts (B-5).
     *
     * @return HasMany<InstallmentPlan, $this>
     */
    public function installmentPlans(): HasMany
    {
        return $this->hasMany(InstallmentPlan::class);
    }

    /**
     * @return HasMany<DeductionBatch, $this>
     */
    public function deductionBatches(): HasMany
    {
        return $this->hasMany(DeductionBatch::class);
    }

    /**
     * @return HasMany<MonthClose, $this>
     */
    public function monthCloses(): HasMany
    {
        return $this->hasMany(MonthClose::class);
    }

    /**
     * @return HasMany<MerchantTransfer, $this>
     */
    public function merchantTransfers(): HasMany
    {
        return $this->hasMany(MerchantTransfer::class);
    }

    /**
     * Banks whose integration is down on a deduction batch still in progress (the «الربط متأخر» shortcut).
     *
     * @param  Builder<self>  $query
     */
    public function scopeLinkLate(Builder $query): void
    {
        $query->whereHas('deductionBatches', fn (Builder $batch) => $batch
            ->whereNotNull('integration_down_at')
            ->whereNotState('status', [Approved::class, Closed::class]));
    }
}
