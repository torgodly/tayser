<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Deductions\DiscrepancyDecision;
use App\Enums\Deductions\DiscrepancyKind;
use App\Models\Concerns\HasPublicId;
use Database\Factories\DeductionDiscrepancyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A results-file row that did not match cleanly (B-5.2 «الفروق»), waiting for the officer's
 * decision before the batch can be approved. The reported account is encrypted.
 *
 * @property int $id
 * @property string $public_id
 * @property int $deduction_batch_id
 * @property int|null $deduction_attempt_id
 * @property int $row_number
 * @property DiscrepancyKind $kind
 * @property string|null $reported_reference
 * @property string|null $reported_account
 * @property int|null $reported_amount
 * @property int|null $expected_amount
 * @property Carbon|null $reported_on
 * @property DiscrepancyDecision|null $decision
 * @property int|null $decided_by_id
 * @property Carbon|null $decided_at
 * @property string|null $decision_note
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read DeductionBatch $batch
 * @property-read DeductionAttempt|null $attempt
 */
#[Fillable(['row_number', 'kind', 'reported_reference', 'reported_account', 'reported_amount', 'expected_amount', 'reported_on'])]
#[Hidden(['id', 'deduction_batch_id', 'deduction_attempt_id', 'decided_by_id', 'reported_account'])]
#[RouteKey('public_id')]
class DeductionDiscrepancy extends Model
{
    /** @use HasFactory<DeductionDiscrepancyFactory> */
    use HasFactory, HasPublicId;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'deduction_attempt_id' => null,
        'reported_reference' => null,
        'reported_account' => null,
        'reported_amount' => null,
        'expected_amount' => null,
        'reported_on' => null,
        'decision' => null,
        'decided_by_id' => null,
        'decided_at' => null,
        'decision_note' => null,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'row_number' => 'integer',
            'kind' => DiscrepancyKind::class,
            'reported_account' => 'encrypted',
            'reported_amount' => 'integer',
            'expected_amount' => 'integer',
            'reported_on' => 'date',
            'decision' => DiscrepancyDecision::class,
            'decided_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<DeductionBatch, $this>
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(DeductionBatch::class, 'deduction_batch_id');
    }

    /**
     * @return BelongsTo<DeductionAttempt, $this>
     */
    public function attempt(): BelongsTo
    {
        return $this->belongsTo(DeductionAttempt::class, 'deduction_attempt_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by_id');
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeUndecided(Builder $query): void
    {
        $query->whereNull('decision');
    }
}
