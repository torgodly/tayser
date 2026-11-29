<?php

declare(strict_types=1);

namespace App\Models;

use App\Data\Activation\ActivationSubmission;
use App\Enums\Activation\ActivationRefusalReason;
use App\Enums\Activation\ActivationRejectionReason;
use App\Enums\Activation\MatchOutcome;
use App\Models\Concerns\HasPublicId;
use App\States\Activation\ActivationStatus;
use App\Support\Money\Lyd;
use Carbon\CarbonInterface;
use Database\Factories\ActivationRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;
use Spatie\ModelStates\HasStates;

/**
 * A customer's request to be activated by their bank (KYC-xxxxx, B-2). The submitted data and the
 * bank's record are encrypted snapshots; `field_matches` is the field-by-field result. The officer
 * has 24 hours, paused while the customer holds the next step.
 *
 * @property int $id
 * @property string $public_id
 * @property string $reference
 * @property int $customer_id
 * @property int $bank_id
 * @property array<string, mixed> $submitted_data
 * @property array<string, mixed>|null $bank_record
 * @property array<string, string> $field_matches
 * @property MatchOutcome $match_outcome
 * @property bool $salary_in_own_name
 * @property ActivationStatus $status
 * @property int|null $assigned_to_id
 * @property Carbon|null $assigned_at
 * @property Carbon $due_at
 * @property Carbon|null $deadline_paused_at
 * @property Carbon|null $escalated_at
 * @property int|null $approved_salary_amount
 * @property int|null $available_amount
 * @property ActivationRejectionReason|null $rejection_reason
 * @property string|null $rejection_note
 * @property int|null $decided_by_id
 * @property Carbon|null $decided_at
 * @property int|null $reopened_by_id
 * @property Carbon|null $reopened_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Fillable(['reference', 'submitted_data', 'bank_record', 'field_matches', 'match_outcome', 'salary_in_own_name', 'due_at'])]
#[Hidden(['id', 'customer_id', 'bank_id', 'submitted_data', 'bank_record', 'approved_salary_amount', 'available_amount', 'assigned_to_id', 'decided_by_id', 'reopened_by_id'])]
#[RouteKey('public_id')]
class ActivationRequest extends Model
{
    /** @use HasFactory<ActivationRequestFactory> */
    use HasFactory, HasPublicId, HasStates;

    public const int DECISION_HOURS = 24;

    public const int REOPEN_WINDOW_DAYS = 7;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'bank_record' => null,
        'salary_in_own_name' => true,
        'assigned_to_id' => null,
        'assigned_at' => null,
        'deadline_paused_at' => null,
        'escalated_at' => null,
        'approved_salary_amount' => null,
        'available_amount' => null,
        'rejection_reason' => null,
        'rejection_note' => null,
        'decided_by_id' => null,
        'decided_at' => null,
        'reopened_by_id' => null,
        'reopened_at' => null,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'submitted_data' => 'encrypted:array',
            'bank_record' => 'encrypted:array',
            'field_matches' => 'array',
            'match_outcome' => MatchOutcome::class,
            'salary_in_own_name' => 'boolean',
            'status' => ActivationStatus::class,
            'rejection_reason' => ActivationRejectionReason::class,
            'approved_salary_amount' => 'integer',
            'available_amount' => 'integer',
            'assigned_at' => 'datetime',
            'due_at' => 'datetime',
            'deadline_paused_at' => 'datetime',
            'escalated_at' => 'datetime',
            'decided_at' => 'datetime',
            'reopened_at' => 'datetime',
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
     * @return BelongsTo<Bank, $this>
     */
    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reopenedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reopened_by_id');
    }

    /**
     * @return HasMany<DocumentRequest, $this>
     */
    public function documentRequests(): HasMany
    {
        return $this->hasMany(DocumentRequest::class);
    }

    /**
     * @return HasOne<DocumentRequest, $this>
     */
    public function latestDocumentRequest(): HasOne
    {
        return $this->hasOne(DocumentRequest::class)->latestOfMany();
    }

    /**
     * Maker-checker requests about this activation (a manager-approved reopen).
     *
     * @return MorphMany<ApprovalRequest, $this>
     */
    public function approvalRequests(): MorphMany
    {
        return $this->morphMany(ApprovalRequest::class, 'subject');
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->whereIn('status', ActivationStatus::openValues());
    }

    public function submission(): ActivationSubmission
    {
        return ActivationSubmission::fromArray($this->submitted_data);
    }

    public function isAssignedTo(User $user): bool
    {
        return $this->assigned_to_id === $user->id;
    }

    /**
     * Why the match result forbids activating, or null when the officer may activate.
     */
    public function activationBlock(): ?ActivationRefusalReason
    {
        return $this->match_outcome->activationBlock($this->salary_in_own_name);
    }

    /**
     * The bank's salary from its file: always the approved salary (B-2.1 «المرتب المعتمد»).
     */
    public function bankSalary(): ?Lyd
    {
        $amount = $this->bank_record['salary_amount'] ?? null;

        return is_int($amount) ? Lyd::ofDirham($amount) : null;
    }

    public function bankExistingDeductions(): Lyd
    {
        $amount = $this->bank_record['existing_deductions_amount'] ?? 0;

        return Lyd::ofDirham(is_int($amount) ? $amount : 0);
    }

    public function hasSalaryDifference(): bool
    {
        $bankSalary = $this->bankSalary();

        return $bankSalary !== null && ! $bankSalary->equals($this->submission()->declaredSalary);
    }

    /**
     * Stops the 24-hour clock while the customer holds the next step (B2-10).
     */
    public function pauseDeadline(): void
    {
        if ($this->deadline_paused_at === null) {
            $this->forceFill(['deadline_paused_at' => now()]);
        }
    }

    /**
     * Restarts the clock: the deadline moves by the time spent waiting for the customer.
     */
    public function resumeDeadline(): void
    {
        if ($this->deadline_paused_at !== null) {
            $this->forceFill([
                'due_at' => $this->due_at->addSeconds((int) $this->deadline_paused_at->diffInSeconds(now())),
                'deadline_paused_at' => null,
            ]);
        }
    }

    public function isOverdue(CarbonInterface $now): bool
    {
        return $this->status->isOpen() && ! $this->status->pausesDeadline() && ! $this->due_at->isAfter($now);
    }
}
