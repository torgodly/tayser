<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Customers\BankAccountType;
use App\Models\Concerns\HasPublicId;
use App\Support\Money\Lyd;
use Database\Factories\BankCustomerRecordFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One customer as the bank's own file knows them (KYC and salary). Activation requests are
 * matched against it field by field; its salary is the approved salary (B-2.1 «المرتب المعتمد»).
 *
 * @property int $id
 * @property string $public_id
 * @property int $bank_id
 * @property string $national_id_hash
 * @property string $name
 * @property string $account_number
 * @property BankAccountType $account_type
 * @property bool $salary_in_own_name
 * @property string|null $employer
 * @property int $salary_amount
 * @property int $existing_deductions_amount
 * @property string|null $phone
 * @property Carbon $synced_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Fillable(['national_id_hash', 'name', 'account_number', 'account_type', 'salary_in_own_name', 'employer', 'salary_amount', 'existing_deductions_amount', 'phone', 'synced_at'])]
#[Hidden(['id', 'bank_id', 'national_id_hash', 'name', 'phone', 'account_number', 'salary_amount', 'existing_deductions_amount'])]
#[RouteKey('public_id')]
class BankCustomerRecord extends Model
{
    /** @use HasFactory<BankCustomerRecordFactory> */
    use HasFactory, HasPublicId;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'salary_in_own_name' => true,
        'employer' => null,
        'existing_deductions_amount' => 0,
        'phone' => null,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'account_number' => 'encrypted',
            'account_type' => BankAccountType::class,
            'salary_in_own_name' => 'boolean',
            'salary_amount' => 'integer',
            'existing_deductions_amount' => 'integer',
            'synced_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Bank, $this>
     */
    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class);
    }

    public function salary(): Lyd
    {
        return Lyd::ofDirham($this->salary_amount);
    }

    public function existingDeductions(): Lyd
    {
        return Lyd::ofDirham($this->existing_deductions_amount);
    }
}
