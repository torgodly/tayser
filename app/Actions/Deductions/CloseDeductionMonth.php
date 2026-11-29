<?php

declare(strict_types=1);

namespace App\Actions\Deductions;

use App\Actions\Governance\RecordAuditEntry;
use App\Actions\Transfers\PrepareMerchantTransfers;
use App\Data\Governance\AuditRecord;
use App\Enums\Deductions\CollectionAlert;
use App\Enums\Deductions\CollectionRefusalReason;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\Permissions\AdminPermission;
use App\Exceptions\Deductions\CollectionRefused;
use App\Models\Bank;
use App\Models\DeductionBatch;
use App\Models\Installment;
use App\Models\MonthClose;
use App\Models\User;
use App\States\Deductions\Approved;
use App\States\Deductions\Closed;
use App\States\Deductions\DeductionBatchStatus;
use App\States\Plans\InstallmentPlanStatus\Active;
use App\States\Plans\InstallmentStatus\InstallmentStatus;
use App\States\Plans\InstallmentStatus\MovedToEnd;
use App\States\Plans\InstallmentStatus\Scheduled;
use App\Support\Deductions\CollectionNotifier;
use App\Support\Deductions\DeductionCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Closes a bank's deduction month (B-5.4, GS7-06): refused while any batch of the month is not
 * approved, any installment still waits for the bank, or one due by then was never sent (H3). The figures are fixed, the month's
 * batches close, the merchants' transfers are prepared and Tayser's finance team is told; after
 * closing, a correction is a ledger adjustment.
 */
class CloseDeductionMonth
{
    use AsAction;

    public function handle(User $actor, Bank $bank, CarbonImmutable $month): MonthClose
    {
        Gate::forUser($actor)->authorize('closeMonth', [DeductionBatch::class, $bank]);
        $month = DeductionCalendar::month($month);

        if ($month->greaterThan(DeductionCalendar::monthOf(now()))) {
            throw new CollectionRefused(CollectionRefusalReason::MonthNotStarted);
        }

        $close = DB::transaction(function () use ($actor, $bank, $month): MonthClose {
            Bank::query()->lockForUpdate()->findOrFail($bank->id);
            $this->ensureClosable($bank, $month);

            $close = $this->record($actor, $bank, $month);
            DeductionBatch::query()->whereBelongsTo($bank)->whereDate('month', $month->toDateString())->whereState('status', Approved::class)
                ->get()->each(fn (DeductionBatch $batch) => $batch->forceFill(['closed_at' => now()])->status->transitionTo(Closed::class));

            RecordAuditEntry::run(new AuditRecord(
                event: AuditEvent::DeductionMonthClosed,
                actor: $actor,
                organization: $bank,
                subject: $close,
                after: $close->only(['succeeded_count', 'succeeded_amount', 'failed_count', 'failed_amount']) + ['month' => $month->format('Y-m')],
            ));
            CollectionNotifier::tayser(CollectionAlert::MonthClosed, ['bank' => $bank->public_id, 'bank_name' => $bank->name, 'month' => $month->format('Y-m')], AdminPermission::FinanceManage);

            return $close;
        });

        PrepareMerchantTransfers::run($bank, $month);

        return $close;
    }

    private function ensureClosable(Bank $bank, CarbonImmutable $month): void
    {
        if ($bank->monthCloses()->whereDate('month', $month->toDateString())->exists()) {
            throw new CollectionRefused(CollectionRefusalReason::MonthAlreadyClosed);
        }

        $open = $bank->deductionBatches()->whereDate('month', $month->toDateString())->whereIn('status', DeductionBatchStatus::unsettledValues())->count();

        if ($open > 0) {
            throw new CollectionRefused(CollectionRefusalReason::MonthHasOpenBatches, ['count' => $open]);
        }

        $pending = Installment::query()->ofBank($bank)->whereDate('due_month', '<=', $month->toDateString())->whereIn('status', InstallmentStatus::awaitingBankValues())->count();

        if ($pending > 0) {
            throw new CollectionRefused(CollectionRefusalReason::MonthHasPendingInstallments, ['count' => $pending]);
        }

        $unsent = Installment::query()->ofBank($bank)->whereHas('plan', fn (Builder $plan) => $plan->whereState('status', Active::class))
            ->whereDate('due_month', '<=', $month->toDateString())->whereState('status', Scheduled::class)->count();

        if ($unsent > 0) {
            throw new CollectionRefused(CollectionRefusalReason::MonthHasUnsentInstallments, ['count' => $unsent]);
        }
    }

    private function record(User $actor, Bank $bank, CarbonImmutable $month): MonthClose
    {
        $ofMonth = fn () => Installment::query()->ofBank($bank)->whereDate('due_month', $month->toDateString());
        $collected = $ofMonth()->whereIn('status', InstallmentStatus::collectedValues());
        $failed = $ofMonth()->whereState('status', MovedToEnd::class);

        $close = $bank->monthCloses()->make([
            'month' => $month->toDateString(),
            'succeeded_count' => $collected->count(),
            'succeeded_amount' => (int) $collected->sum('amount'),
            'failed_count' => $failed->count(),
            'failed_amount' => (int) $failed->sum('amount'),
            'closed_at' => now(),
        ]);
        $close->closedBy()->associate($actor)->save();

        return $close;
    }
}
