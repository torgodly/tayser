<?php

declare(strict_types=1);

namespace App\Support\Deductions;

use App\Data\Deductions\ReportedDeduction;
use App\Enums\Deductions\AttemptSource;
use App\Enums\Deductions\DeductionFailureReason;
use App\Enums\Deductions\DeductionResult;
use App\Enums\Deductions\DiscrepancyKind;
use App\Models\DeductionAttempt;
use App\Models\DeductionBatch;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use Throwable;

/**
 * Matches a results file to the batch (B-5.2 «المطابقة التلقائية»), by installment reference and
 * account number. The full amount is a deduction and zero a failure; anything else is a
 * discrepancy for the officer: a partial deduction (recorded as failed, R4.2), an unknown account
 * or installment, the same installment twice (counted once; a corrected amount may replace the
 * recorded result), or more than the installment.
 */
final class DeductionResultsMatcher
{
    /** @var array<string, true> */
    private array $seen = [];

    /** @var array<string, int> */
    private array $tally = ['rows' => 0, 'matched' => 0];

    /** Rows that tell the batch something new: a result, a discrepancy to decide, a correction. */
    private int $informative = 0;

    /**
     * @param  Collection<string, DeductionAttempt>  $attempts
     */
    public function __construct(private readonly DeductionBatch $batch, private readonly Collection $attempts, private readonly User $actor) {}

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<string, int> rows, matched, and the count of each discrepancy kind
     */
    public function apply(array $rows): array
    {
        foreach ($rows as $number => $row) {
            $this->tally['rows']++;
            $this->row($number, $row);
        }

        return $this->tally;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function row(int $number, array $row): void
    {
        $reference = DeductionFileColumns::text($row[DeductionFileColumns::INSTALLMENT] ?? null);
        $account = DeductionResultsFile::digits($row[DeductionFileColumns::ACCOUNT] ?? null);
        $amount = DeductionResultsFile::dirham($row[DeductionFileColumns::DEDUCTED_AMOUNT] ?? null);
        $on = self::date($row[DeductionFileColumns::DEDUCTED_ON] ?? null);
        $attempt = $this->attempts->get($reference);

        if ($attempt === null || $amount === null || DeductionResultsFile::digits($attempt->installment->plan->customer->account_number) !== $account) {
            $this->discrepancy(DiscrepancyKind::Unknown, $number, $reference, $account, $amount, $on, null);

            return;
        }

        if (isset($this->seen[$reference]) || $attempt->hasResult()) {
            $this->informative += ! isset($this->seen[$reference]) && $attempt->reported_amount !== $amount ? 1 : 0;
            $this->discrepancy(DiscrepancyKind::Duplicate, $number, $reference, $account, $amount, $on, $attempt);

            return;
        }

        $this->seen[$reference] = true;
        $this->matched($number, $row, $attempt, $amount, $on);
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function matched(int $number, array $row, DeductionAttempt $attempt, int $amount, ?CarbonImmutable $on): void
    {
        $reason = DeductionFailureReason::tryFrom(DeductionFileColumns::text($row[DeductionFileColumns::REASON] ?? null));
        $reference = $attempt->installment->reference;

        match (true) {
            $amount === $attempt->amount => AttemptResults::record($attempt, new ReportedDeduction($reference, DeductionResult::Success, null, $amount, $on), AttemptSource::File, $this->actor),
            $amount === 0 => AttemptResults::record($attempt, new ReportedDeduction($reference, DeductionResult::Failed, $reason, 0, $on), AttemptSource::File, $this->actor),
            $amount < $attempt->amount => $this->discrepancy(DiscrepancyKind::Partial, $number, $reference, null, $amount, $on, $attempt),
            default => $this->discrepancy(DiscrepancyKind::HigherAmount, $number, $reference, null, $amount, $on, $attempt),
        };

        if ($attempt->hasResult()) {
            $this->tally['matched']++;
        }

        $this->informative++;
    }

    /**
     * Whether any row matched the batch with something new (wave 3 L2): a file of another bank or
     * month, or one already uploaded, has none and is refused.
     */
    public function hasNewResults(): bool
    {
        return $this->informative > 0;
    }

    private function discrepancy(DiscrepancyKind $kind, int $number, string $reference, ?string $account, ?int $amount, ?CarbonImmutable $on, ?DeductionAttempt $attempt): void
    {
        $this->batch->discrepancies()->make([
            'row_number' => $number,
            'kind' => $kind,
            'reported_reference' => $reference === '' ? null : mb_substr($reference, 0, 64),
            'reported_account' => $account === '' ? null : $account,
            'reported_amount' => $amount,
            'expected_amount' => $attempt?->amount,
            'reported_on' => $on?->toDateString(),
        ])->attempt()->associate($attempt)->save();

        $this->tally[$kind->value] = ($this->tally[$kind->value] ?? 0) + 1;
    }

    private static function date(mixed $cell): ?CarbonImmutable
    {
        try {
            return match (true) {
                is_int($cell), is_float($cell) => CarbonImmutable::instance(ExcelDate::excelToDateTimeObject($cell)),
                is_string($cell) && trim($cell) !== '' => CarbonImmutable::parse($cell),
                default => null,
            };
        } catch (Throwable) {
            return null;
        }
    }
}
