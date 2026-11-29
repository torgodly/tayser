<?php

declare(strict_types=1);

namespace App\Actions\Deductions;

use App\Enums\Organizations\BankStatus;
use App\Models\Bank;
use App\Models\DeductionBatch;
use App\Models\Installment;
use App\States\Deductions\DeductionBatchStatus;
use App\States\Deductions\Draft;
use App\States\Plans\InstallmentPlanStatus\Active;
use App\States\Plans\InstallmentStatus\InstallmentStatus;
use App\States\Plans\InstallmentStatus\Scheduled;
use App\Support\Deductions\DeductionCalendar;
use App\Support\Deductions\MissedInstallments;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The deduction-day and retry-day job (ADR 0001 §8, Changelog 3.2), run daily in Tripoli time.
 * For each active bank it walks every open month, from the oldest with work left (an installment
 * still to send or answer, or an unsettled batch) up to the current one, so a missed run or a
 * late approval is caught up in the month it belongs to (H3): from the month's deduction day (25)
 * its first attempt is sent with that month's installments only; from its retry day (28), once
 * the first attempt is approved, its failures are retried. An installment that missed its
 * month's first attempt moves a month later (MissedInstallments). A re-run sends nothing new.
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
        $current = DeductionCalendar::monthOf(now());
        $sent = 0;

        foreach (Bank::query()->where('status', BankStatus::Active)->orderBy('id')->get() as $bank) {
            for ($month = $this->oldestOpenMonth($bank, $current); $month->lessThanOrEqualTo($current); $month = $month->addMonthNoOverflow()) {
                $sent += $this->runMonth($bank, $month, $today);
            }
        }

        return $sent;
    }

    private function runMonth(Bank $bank, CarbonImmutable $month, CarbonImmutable $today): int
    {
        if ($bank->monthCloses()->whereDate('month', $month->toDateString())->exists()) {
            MissedInstallments::postpone($bank, $month);

            return 0;
        }

        $sent = 0;

        if ($today->greaterThanOrEqualTo(DeductionCalendar::deductionDate($bank, $month))) {
            $sent += $this->send($bank, $month, DeductionBatch::FIRST_ATTEMPT);
            MissedInstallments::postpone($bank, $month);
        }

        if ($today->greaterThanOrEqualTo(DeductionCalendar::retryDate($bank, $month)) && $this->firstAttemptSettled($bank, $month)) {
            $sent += $this->send($bank, $month, DeductionBatch::RETRY_ATTEMPT);
        }

        return $sent;
    }

    /**
     * The oldest month with work left: an installment of an active plan still to send or waiting
     * for the bank, or a batch not approved yet. The current month when there is none.
     */
    private function oldestOpenMonth(Bank $bank, CarbonImmutable $current): CarbonImmutable
    {
        $installment = Installment::query()->ofBank($bank)
            ->whereHas('plan', fn (Builder $plan) => $plan->whereState('status', Active::class))
            ->whereIn('status', [Scheduled::$name, ...InstallmentStatus::awaitingBankValues()])
            ->whereDate('due_month', '<=', $current->toDateString())->min('due_month');
        $batch = $bank->deductionBatches()->whereIn('status', DeductionBatchStatus::unsettledValues())->min('month');
        $oldest = collect([$installment, $batch])->filter()
            ->map(fn (mixed $date): CarbonImmutable => DeductionCalendar::month(CarbonImmutable::parse((string) $date)))
            ->sort()->first();

        return $oldest === null || $oldest->greaterThan($current) ? $current : $oldest;
    }

    private function send(Bank $bank, CarbonImmutable $month, int $attemptNo): int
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
