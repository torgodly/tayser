<?php

declare(strict_types=1);

namespace App\Actions\Deductions;

use App\Enums\Deductions\DeductionMethod;
use App\Enums\Organizations\BankIntegrationMode;
use App\Models\Bank;
use App\Models\DeductionBatch;
use App\Models\Installment;
use App\States\Plans\InstallmentPlanStatus\Active;
use App\States\Plans\InstallmentStatus\Due;
use App\States\Plans\InstallmentStatus\Retrying;
use App\States\Plans\InstallmentStatus\Scheduled;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Drafts a bank's batch for a month and attempt (B-5.0): attempt 1 takes the installments of the
 * bank's active plans falling due in that month (they become due, «قابل للخصم»); attempt 2 (the
 * retry day) takes the month's installments whose first attempt failed. Only that month's: an
 * earlier month is sent in its own batch, so one salary is never charged two months of a plan in
 * one attempt (H3). No installment means no
 * batch. Idempotent: the month's batch for the attempt is returned as it is.
 */
class PrepareDeductionBatch
{
    use AsAction;

    public function handle(Bank $bank, CarbonImmutable $month, int $attemptNo): ?DeductionBatch
    {
        $existing = $this->existing($bank, $month, $attemptNo);

        if ($existing !== null) {
            return $existing;
        }

        try {
            return DB::transaction(fn (): ?DeductionBatch => $this->draft($bank, $month, $attemptNo));
        } catch (UniqueConstraintViolationException) {
            return $this->existing($bank, $month, $attemptNo);
        }
    }

    private function draft(Bank $bank, CarbonImmutable $month, int $attemptNo): ?DeductionBatch
    {
        $installments = Installment::query()
            ->whereHas('plan', fn (Builder $plan) => $plan->whereBelongsTo($bank)->whereState('status', Active::class))
            ->whereState('status', $attemptNo === DeductionBatch::FIRST_ATTEMPT ? Scheduled::class : Retrying::class)
            ->whereDate('due_month', $month->toDateString())
            ->orderBy('id')->lockForUpdate()->get();

        if ($installments->isEmpty()) {
            return null;
        }

        $batch = new DeductionBatch([
            'reference' => DeductionBatch::referenceFor($month, $attemptNo, $bank),
            'month' => $month->toDateString(),
            'attempt_no' => $attemptNo,
            'method' => $bank->integration_mode === BankIntegrationMode::Api ? DeductionMethod::Api : DeductionMethod::File,
        ]);
        $batch->forceFill(['expected_count' => $installments->count(), 'expected_amount' => (int) $installments->sum('amount')]);
        $batch->bank()->associate($bank)->save();

        foreach ($installments as $installment) {
            $batch->attempts()->make(['attempt_no' => $attemptNo, 'amount' => $installment->amount])->installment()->associate($installment)->save();

            if ($installment->status instanceof Scheduled) {
                $installment->status->transitionTo(Due::class);
            }
        }

        return $batch;
    }

    private function existing(Bank $bank, CarbonImmutable $month, int $attemptNo): ?DeductionBatch
    {
        return $bank->deductionBatches()->whereDate('month', $month->toDateString())->where('attempt_no', $attemptNo)->first();
    }
}
