<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Deductions\DeductionMethod;
use App\Models\Concerns\HasPublicId;
use App\States\Deductions\DeductionBatchStatus;
use App\Support\Money\Lyd;
use Carbon\CarbonInterface;
use Database\Factories\DeductionBatchFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Spatie\ModelStates\HasStates;

/**
 * A bank's deduction run for a month and attempt (docs/domain.md §5, B-5.1), referenced
 * `DED-2026-11-A` (attempt 1) or `-B` (the retry). Sent through the bank's gateway as an API call
 * or an Excel file, reconciled and approved by the bank's collection staff.
 *
 * @property int $id
 * @property string $public_id
 * @property string $reference
 * @property int $bank_id
 * @property Carbon $month
 * @property int $attempt_no
 * @property DeductionMethod $method
 * @property DeductionBatchStatus $status
 * @property int $expected_count
 * @property int $expected_amount
 * @property int $succeeded_count
 * @property int $succeeded_amount
 * @property int $failed_count
 * @property int $failed_amount
 * @property string|null $export_path
 * @property Carbon|null $exported_at
 * @property string|null $result_path
 * @property int|null $imported_by_id
 * @property Carbon|null $results_imported_at
 * @property Carbon|null $reconciled_at
 * @property int|null $approved_by_id
 * @property Carbon|null $approved_at
 * @property Carbon|null $closed_at
 * @property Carbon|null $integration_down_at
 * @property Carbon|null $reminded_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Bank $bank
 */
#[Fillable(['reference', 'month', 'attempt_no', 'method'])]
#[Hidden(['id', 'bank_id', 'imported_by_id', 'approved_by_id', 'export_path', 'result_path'])]
#[RouteKey('public_id')]
class DeductionBatch extends Model
{
    /** @use HasFactory<DeductionBatchFactory> */
    use HasFactory, HasPublicId, HasStates;

    public const int FIRST_ATTEMPT = 1;

    public const int RETRY_ATTEMPT = 2;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'expected_count' => 0,
        'expected_amount' => 0,
        'succeeded_count' => 0,
        'succeeded_amount' => 0,
        'failed_count' => 0,
        'failed_amount' => 0,
        'export_path' => null,
        'exported_at' => null,
        'result_path' => null,
        'imported_by_id' => null,
        'results_imported_at' => null,
        'reconciled_at' => null,
        'approved_by_id' => null,
        'approved_at' => null,
        'closed_at' => null,
        'integration_down_at' => null,
        'reminded_at' => null,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'month' => 'date',
            'attempt_no' => 'integer',
            'method' => DeductionMethod::class,
            'status' => DeductionBatchStatus::class,
            'expected_count' => 'integer',
            'expected_amount' => 'integer',
            'succeeded_count' => 'integer',
            'succeeded_amount' => 'integer',
            'failed_count' => 'integer',
            'failed_amount' => 'integer',
            'exported_at' => 'datetime',
            'results_imported_at' => 'datetime',
            'reconciled_at' => 'datetime',
            'approved_at' => 'datetime',
            'closed_at' => 'datetime',
            'integration_down_at' => 'datetime',
            'reminded_at' => 'datetime',
        ];
    }

    public static function referenceFor(CarbonInterface $month, int $attemptNo, Bank $bank): string
    {
        return sprintf('DED-%s-%s-%s', $month->format('Y-m'), $attemptNo === self::FIRST_ATTEMPT ? 'A' : 'B', $bank->code);
    }

    /**
     * @return BelongsTo<Bank, $this>
     */
    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class);
    }

    /**
     * @return HasMany<DeductionAttempt, $this>
     */
    public function attempts(): HasMany
    {
        return $this->hasMany(DeductionAttempt::class);
    }

    /**
     * @return HasMany<DeductionDiscrepancy, $this>
     */
    public function discrepancies(): HasMany
    {
        return $this->hasMany(DeductionDiscrepancy::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function importedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'imported_by_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by_id');
    }

    public function isRetry(): bool
    {
        return $this->attempt_no === self::RETRY_ATTEMPT;
    }

    public function expectedAmount(): Lyd
    {
        return Lyd::ofDirham($this->expected_amount);
    }
}
