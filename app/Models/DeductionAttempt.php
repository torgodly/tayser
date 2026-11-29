<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Deductions\AttemptSource;
use App\Enums\Deductions\DeductionFailureReason;
use App\Enums\Deductions\DeductionResult;
use App\Models\Concerns\HasPublicId;
use App\Support\Money\Lyd;
use Database\Factories\DeductionAttemptFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * One installment in one batch (docs/domain.md §5): attempt 1 on the deduction day, 2 on the retry
 * day. `result` stays empty until the bank reports it; approving the batch applies it.
 *
 * @property int $id
 * @property string $public_id
 * @property int $installment_id
 * @property int $deduction_batch_id
 * @property int $attempt_no
 * @property int $amount
 * @property DeductionResult|null $result
 * @property DeductionFailureReason|null $reason
 * @property int|null $reported_amount
 * @property Carbon|null $reported_on
 * @property AttemptSource|null $source
 * @property int|null $recorded_by_id
 * @property Carbon|null $resulted_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Installment $installment
 * @property-read DeductionBatch $batch
 * @property-read Collection<int, DeductionDiscrepancy> $discrepancies
 */
#[Fillable(['attempt_no', 'amount'])]
#[Hidden(['id', 'installment_id', 'deduction_batch_id', 'recorded_by_id'])]
#[RouteKey('public_id')]
class DeductionAttempt extends Model
{
    /** @use HasFactory<DeductionAttemptFactory> */
    use HasFactory, HasPublicId;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'result' => null,
        'reason' => null,
        'reported_amount' => null,
        'reported_on' => null,
        'source' => null,
        'recorded_by_id' => null,
        'resulted_at' => null,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'attempt_no' => 'integer',
            'amount' => 'integer',
            'result' => DeductionResult::class,
            'reason' => DeductionFailureReason::class,
            'reported_amount' => 'integer',
            'reported_on' => 'date',
            'source' => AttemptSource::class,
            'resulted_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Installment, $this>
     */
    public function installment(): BelongsTo
    {
        return $this->belongsTo(Installment::class);
    }

    /**
     * @return BelongsTo<DeductionBatch, $this>
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(DeductionBatch::class, 'deduction_batch_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_id');
    }

    /**
     * @return HasMany<DeductionDiscrepancy, $this>
     */
    public function discrepancies(): HasMany
    {
        return $this->hasMany(DeductionDiscrepancy::class, 'deduction_attempt_id');
    }

    public function amount(): Lyd
    {
        return Lyd::ofDirham($this->amount);
    }

    public function hasResult(): bool
    {
        return $this->result !== null;
    }

    public function succeeded(): bool
    {
        return $this->result?->isSuccess() ?? false;
    }
}
