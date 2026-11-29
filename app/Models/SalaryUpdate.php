<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Customers\SalaryUpdateSource;
use App\Enums\Customers\SalaryUpdateStatus;
use App\Models\Concerns\HasPublicId;
use App\Support\Money\Lyd;
use Database\Factories\SalaryUpdateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A new salary reported by the customer or by the bank's salary file, waiting for the bank to
 * confirm it (the monthly capacity is then recalculated) or keep the previous one with a reason.
 *
 * @property int $id
 * @property string $public_id
 * @property int $customer_id
 * @property SalaryUpdateSource $source
 * @property SalaryUpdateStatus $status
 * @property int|null $previous_salary_amount
 * @property int $new_salary_amount
 * @property int|null $confirmed_salary_amount
 * @property int|null $previous_available_amount
 * @property int|null $new_available_amount
 * @property int|null $decided_by_id
 * @property Carbon|null $decided_at
 * @property string|null $decision_reason
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Fillable(['source', 'status', 'previous_salary_amount', 'new_salary_amount'])]
#[Hidden(['id', 'customer_id', 'decided_by_id', 'previous_salary_amount', 'new_salary_amount', 'confirmed_salary_amount', 'previous_available_amount', 'new_available_amount'])]
#[RouteKey('public_id')]
class SalaryUpdate extends Model
{
    /** @use HasFactory<SalaryUpdateFactory> */
    use HasFactory, HasPublicId;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
        'previous_salary_amount' => null,
        'confirmed_salary_amount' => null,
        'previous_available_amount' => null,
        'new_available_amount' => null,
        'decided_by_id' => null,
        'decided_at' => null,
        'decision_reason' => null,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'source' => SalaryUpdateSource::class,
            'status' => SalaryUpdateStatus::class,
            'previous_salary_amount' => 'integer',
            'new_salary_amount' => 'integer',
            'confirmed_salary_amount' => 'integer',
            'previous_available_amount' => 'integer',
            'new_available_amount' => 'integer',
            'decided_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by_id');
    }

    public function newSalary(): Lyd
    {
        return Lyd::ofDirham($this->new_salary_amount);
    }

    public function isPending(): bool
    {
        return $this->status === SalaryUpdateStatus::Pending;
    }
}
