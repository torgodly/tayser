<?php

declare(strict_types=1);

namespace App\Actions\Deductions;

use App\Enums\Organizations\BankStatus;
use App\Models\Bank;
use App\Models\DeductionBatch;
use App\States\Deductions\DeductionBatchStatus;
use App\States\Deductions\Draft;
use App\Support\Deductions\DeductionCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The deduction-day and retry-day job (ADR 0001 §8, Changelog 3.2), run daily in Tripoli time.
 * For each active bank: from its deduction day (25) the month's first attempt is sent; from its
 * retry day (28), once the first attempt is approved, the month's failures are retried. A day
 * missed is caught up on the next run; a re-run sends nothing new.
 */
class RunDeductionDays
{
    use AsAction;

    public string $commandSignature = 'deductions:run-days';

    public string $commandDescription = 'Send the deduction-day and retry-day batches that are due, in Tripoli time.';

    /**
     * @return int the batches sent or settled on this run
     */
    public function handle(): int
    {
        $today = DeductionCalendar::today();
        $month = DeductionCalendar::monthOf(now());
        $sent = 0;

        foreach (Bank::query()->where('status', BankStatus::Active)->orderBy('id')->get() as $bank) {
            if ($today->greaterThanOrEqualTo(DeductionCalendar::deductionDate($bank, $month))) {
                $sent += $this->run($bank, $month, DeductionBatch::FIRST_ATTEMPT);
            }

            if ($today->greaterThanOrEqualTo(DeductionCalendar::retryDate($bank, $month)) && $this->firstAttemptSettled($bank, $month)) {
                $sent += $this->run($bank, $month, DeductionBatch::RETRY_ATTEMPT);
            }
        }

        return $sent;
    }

    private function run(Bank $bank, CarbonImmutable $month, int $attemptNo): int
    {
        $before = $bank->deductionBatches()->whereDate('month', $month->toDateString())->where('attempt_no', $attemptNo)->first();

        if ($before !== null && ! $before->status instanceof Draft) {
            return 0;
        }

        return RunDeductionAttempt::run($bank, $month, $attemptNo) === null ? 0 : 1;
    }

    private function firstAttemptSettled(Bank $bank, CarbonImmutable $month): bool
    {
        $first = $bank->deductionBatches()->whereDate('month', $month->toDateString())->where('attempt_no', DeductionBatch::FIRST_ATTEMPT)->first();

        return $first !== null && ! in_array($first->status->getValue(), DeductionBatchStatus::unsettledValues(), true);
    }

    public function asCommand(Command $command): void
    {
        $command->info("Sent {$this->handle()} deduction batch(es).");
    }
}
