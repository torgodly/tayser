<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Customers\CustomerSuspensionReason;
use App\Enums\Governance\SensitiveField;
use App\Enums\Identity\Portal;
use App\Models\Concerns\HasPublicId;
use App\Models\Contracts\HasSensitiveFields;
use App\Models\Contracts\Shopper;
use App\States\Customers\CustomerStatus;
use App\Support\Money\Lyd;
use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Propaganistas\LaravelPhone\Casts\E164PhoneNumberCast;
use Propaganistas\LaravelPhone\PhoneNumber;
use Spatie\ModelStates\HasStates;

/**
 * A buyer in the app (not a staff user, ADR 0001 §2). The national ID and account number are
 * encrypted at rest; the bank's salary is the source of truth for the monthly capacity
 * (`available_amount`, docs/spec/rules.md R1.2). Only the customer's own bank and Tayser may
 * reveal the national ID and salary; merchants never (ADR 0003 §4).
 *
 * @property int $id
 * @property string $public_id
 * @property int|null $bank_id
 * @property string $name
 * @property PhoneNumber $phone
 * @property string $national_id
 * @property string $national_id_hash
 * @property string|null $account_number
 * @property string|null $employer
 * @property string|null $sector
 * @property int|null $declared_salary_amount
 * @property int|null $bank_salary_amount
 * @property int $existing_deductions_amount
 * @property int|null $limit_ratio_bps
 * @property int|null $available_amount
 * @property CustomerStatus $status
 * @property string|null $status_before_freeze
 * @property Carbon|null $activated_at
 * @property int|null $activated_by_id
 * @property CustomerSuspensionReason|null $suspension_reason
 * @property string|null $suspension_note
 * @property Carbon|null $suspended_at
 * @property int|null $suspended_by_id
 * @property Carbon|null $salary_transferred_at
 * @property Carbon|null $failure_flagged_at
 * @property string|null $purchase_blocked_reason
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Fillable(['name', 'phone', 'employer', 'sector', 'declared_salary_amount'])]
#[Hidden(['id', 'bank_id', 'national_id', 'national_id_hash', 'account_number', 'declared_salary_amount', 'bank_salary_amount', 'available_amount', 'existing_deductions_amount', 'limit_ratio_bps', 'phone', 'activated_by_id', 'suspended_by_id'])]
#[RouteKey('public_id')]
class Customer extends Model implements HasSensitiveFields, Shopper
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory, HasPublicId, HasStates;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'bank_id' => null,
        'account_number' => null,
        'employer' => null,
        'sector' => null,
        'declared_salary_amount' => null,
        'bank_salary_amount' => null,
        'existing_deductions_amount' => 0,
        'limit_ratio_bps' => null,
        'available_amount' => null,
        'activated_at' => null,
        'activated_by_id' => null,
        'suspension_reason' => null,
        'suspension_note' => null,
        'suspended_at' => null,
        'suspended_by_id' => null,
        'salary_transferred_at' => null,
        'failure_flagged_at' => null,
        'purchase_blocked_reason' => null,
        'status_before_freeze' => null,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'phone' => E164PhoneNumberCast::class.':LY',
            'national_id' => 'encrypted',
            'account_number' => 'encrypted',
            'declared_salary_amount' => 'integer',
            'bank_salary_amount' => 'integer',
            'existing_deductions_amount' => 'integer',
            'limit_ratio_bps' => 'integer',
            'available_amount' => 'integer',
            'status' => CustomerStatus::class,
            'suspension_reason' => CustomerSuspensionReason::class,
            'activated_at' => 'datetime',
            'suspended_at' => 'datetime',
            'salary_transferred_at' => 'datetime',
            'failure_flagged_at' => 'datetime',
        ];
    }

    /**
     * The keyed hash the national ID is looked up by; the ID itself is stored encrypted.
     */
    public static function hashNationalId(string $nationalId): string
    {
        return hash_hmac('sha256', (string) preg_replace('/\D/', '', $nationalId), (string) config('app.key'));
    }

    /**
     * @return BelongsTo<Bank, $this>
     */
    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class);
    }

    /**
     * @return HasMany<ActivationRequest, $this>
     */
    public function activationRequests(): HasMany
    {
        return $this->hasMany(ActivationRequest::class);
    }

    /**
     * @return HasMany<SalaryUpdate, $this>
     */
    public function salaryUpdates(): HasMany
    {
        return $this->hasMany(SalaryUpdate::class);
    }

    /**
     * @return HasMany<CapacityHold, $this>
     */
    public function capacityHolds(): HasMany
    {
        return $this->hasMany(CapacityHold::class);
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * @return HasMany<Checkout, $this>
     */
    public function checkouts(): HasMany
    {
        return $this->hasMany(Checkout::class);
    }

    /**
     * @return HasMany<SaleSession, $this>
     */
    public function saleSessions(): HasMany
    {
        return $this->hasMany(SaleSession::class);
    }

    /**
     * @return HasMany<InstallmentPlan, $this>
     */
    public function installmentPlans(): HasMany
    {
        return $this->hasMany(InstallmentPlan::class);
    }

    /**
     * @return HasMany<RiskFlag, $this>
     */
    public function riskFlags(): HasMany
    {
        return $this->hasMany(RiskFlag::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function activatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'activated_by_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function suspendedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'suspended_by_id');
    }

    public function bankSalary(): ?Lyd
    {
        return $this->bank_salary_amount === null ? null : Lyd::ofDirham($this->bank_salary_amount);
    }

    public function declaredSalary(): ?Lyd
    {
        return $this->declared_salary_amount === null ? null : Lyd::ofDirham($this->declared_salary_amount);
    }

    /**
     * The monthly capacity the bank granted: salary × policy ratio − other deductions on the account.
     */
    public function monthlyLimit(): Lyd
    {
        return Lyd::ofDirham($this->available_amount ?? 0);
    }

    public function existingDeductions(): Lyd
    {
        return Lyd::ofDirham($this->existing_deductions_amount);
    }

    /**
     * Whether the customer may start a new installment purchase right now.
     */
    public function canPurchase(): bool
    {
        return $this->status->canPurchase() && $this->purchase_blocked_reason === null;
    }

    /**
     * Only the customer's own bank and Tayser staff may reveal, on top of their portal's reveal
     * permission; merchants never (docs/spec/admin-web.md A-2.1, ADR 0003 §4).
     */
    public function allowsSensitiveRevealTo(User $viewer, SensitiveField $field): bool
    {
        return match ($viewer->portal()) {
            Portal::Bank => $this->bank_id !== null && $viewer->organization_id === $this->bank_id,
            Portal::Admin => true,
            Portal::Merchant => false,
        };
    }

    /**
     * Limit increases asked for this customer (MW8, B-4).
     *
     * @return HasMany<LimitIncreaseRequest, $this>
     */
    public function limitIncreaseRequests(): HasMany
    {
        return $this->hasMany(LimitIncreaseRequest::class);
    }

    /**
     * @return HasMany<OrderRating, $this>
     */
    public function orderRatings(): HasMany
    {
        return $this->hasMany(OrderRating::class);
    }

    /**
     * The abbreviated name merchants and the public see (merchant-web.md §0 privacy, «سالم و.»):
     * the first name and the first letter of the family name, without its «ال».
     */
    public function shopperDisplayName(): string
    {
        $words = preg_split('/\s+/u', trim($this->name), -1, PREG_SPLIT_NO_EMPTY) ?: [$this->name];

        if (count($words) < 2) {
            return $words[0];
        }

        $family = (string) end($words);
        $family = mb_strlen($family) > 2 && str_starts_with($family, 'ال') ? mb_substr($family, 2) : $family;

        return $words[0].' '.mb_substr($family, 0, 1).'.';
    }
}
