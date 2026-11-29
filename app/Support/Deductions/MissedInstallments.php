<?php

declare(strict_types=1);

namespace App\Support\Deductions;

use App\Actions\Customers\NotifyCustomer;
use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Enums\Deductions\CollectionMessage;
use App\Enums\Governance\AuditEvent;
use App\Models\Bank;
use App\Models\Installment;
use App\States\Plans\InstallmentPlanStatus\Active;
use App\States\Plans\InstallmentStatus\Scheduled;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Installments that missed their month's first attempt (H3, wave 3 review): a plan created after
 * the month's batch went to the bank, or a replacement added after it. A salary is never charged
 * two months of one plan in one attempt, so such an installment is never added to a later month's
 * batch: it and the plan's later scheduled installments move one month later (the plan grows by a
 * month). Nothing failed, so nothing is posted, no failure counts and no fee is charged; the
 * customer is told the new date.
 */
final class MissedInstallments
{
    /**
     * @return int the installments postponed
     */
    public static function postpone(Bank $bank, CarbonImmutable $month): int
    {
        $missed = Installment::query()->ofBank($bank)
            ->whereHas('plan', fn (Builder $plan) => $plan->whereState('status', Active::class))
            ->whereState('status', Scheduled::class)->whereDate('due_month', $month->toDateString())
            ->orderBy('id')->pluck('id');

        foreach ($missed as $id) {
            DB::transaction(fn () => self::shift($bank, $id));
        }

        return $missed->count();
    }

    private static function shift(Bank $bank, int $id): void
    {
        $installment = Installment::query()->with(['plan.customer', 'plan.merchant', 'plan.bank'])->lockForUpdate()->find($id);

        if ($installment === null || ! $installment->status instanceof Scheduled) {
            return;
        }

        $plan = $installment->plan;
        $from = $installment->due_month->toDateString();
        $plan->installments()->whereState('status', Scheduled::class)->where('sequence', '>=', $installment->sequence)
            ->orderByDesc('sequence')->lockForUpdate()->get()
            ->each(fn (Installment $later) => $later->forceFill(['due_month' => DeductionCalendar::month($later->due_month)->addMonthNoOverflow()->toDateString()])->save());

        $last = $plan->installments()->orderByDesc('due_month')->firstOrFail();
        $plan->forceFill(['ends_on' => DeductionCalendar::deductionDate($bank, $last->due_month)->toDateString()])->save();
        $installment->refresh();

        RecordAuditEntry::run(new AuditRecord(
            event: AuditEvent::InstallmentPostponed,
            actor: null,
            organization: $bank,
            subject: $installment,
            before: ['due_month' => $from],
            after: ['due_month' => $installment->due_month->toDateString(), 'plan_ends_on' => $plan->ends_on->toDateString()],
        ));
        NotifyCustomer::run($plan->customer, CollectionMessage::InstallmentPostponed, [
            'amount' => $installment->amount()->format(),
            'store' => $plan->merchant->trade_name,
            'date' => DeductionCalendar::deductionDate($bank, $installment->due_month)->toDateString(),
        ]);
    }
}
