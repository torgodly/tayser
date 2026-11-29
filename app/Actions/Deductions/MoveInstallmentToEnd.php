<?php

declare(strict_types=1);

namespace App\Actions\Deductions;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Enums\Deductions\CollectionRefusalReason;
use App\Enums\Governance\AuditEvent;
use App\Exceptions\Deductions\CollectionRefused;
use App\Models\Bank;
use App\Models\DeductionBatch;
use App\Models\Installment;
use App\Models\User;
use App\Support\Deductions\InstallmentCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The officer moves a failed installment to the end of the plan now instead of waiting for the
 * retry (B-5.3 «نقل لآخر الخطة الآن», GS7-03): no fees, the plan grows by a month, the customer is
 * told the new date and the plan is updated everywhere. The pending retry is cancelled.
 */
class MoveInstallmentToEnd
{
    use AsAction;

    public function handle(User $actor, Bank $bank, Installment $installment): Installment
    {
        Gate::forUser($actor)->authorize('manageBank', [DeductionBatch::class, $bank]);

        return DB::transaction(function () use ($actor, $bank, $installment): Installment {
            InstallmentCollection::lockOpenBatches($installment);
            $locked = Installment::query()->ofBank($bank)->with(['plan.customer', 'plan.merchant', 'plan.bank'])->lockForUpdate()->findOrFail($installment->id);

            if (! $locked->awaitsRetry()) {
                throw new CollectionRefused(CollectionRefusalReason::WrongStep);
            }

            InstallmentCollection::cancelPendingRetry($locked);
            $replacement = InstallmentCollection::failMonth($locked);

            RecordAuditEntry::run(new AuditRecord(
                event: AuditEvent::InstallmentMovedToEnd,
                actor: $actor,
                organization: $bank,
                subject: $locked,
                after: ['replacement' => $replacement->reference, 'due_month' => $replacement->due_month->toDateString()],
            ));

            return $replacement;
        });
    }
}
