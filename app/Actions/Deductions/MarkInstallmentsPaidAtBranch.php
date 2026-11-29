<?php

declare(strict_types=1);

namespace App\Actions\Deductions;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Deductions\BranchPayment;
use App\Data\Governance\AuditRecord;
use App\Enums\Deductions\CollectionRefusalReason;
use App\Enums\Deductions\DeductionMethod;
use App\Enums\Governance\AuditEvent;
use App\Exceptions\Deductions\CollectionRefused;
use App\Models\Bank;
use App\Models\DeductionBatch;
use App\Models\Installment;
use App\Models\User;
use App\States\Plans\InstallmentStatus\Failed;
use App\Support\Deductions\InstallmentCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Marks failed installments as paid in cash at a bank branch, one by one or in bulk (B-5.3,
 * B5-06): a receipt number for each, recorded under the officer's name. The pending retry is
 * cancelled and the installment counts as deducted (and is transferred to the merchant like any
 * other). All or none: one installment that cannot be marked refuses the whole set.
 */
class MarkInstallmentsPaidAtBranch
{
    use AsAction;

    /**
     * @param  list<BranchPayment>  $payments
     */
    public function handle(User $actor, Bank $bank, array $payments): void
    {
        Gate::forUser($actor)->authorize('manageBank', [DeductionBatch::class, $bank]);

        if ($payments === []) {
            throw new InvalidArgumentException('Mark at least one installment.');
        }

        DB::transaction(function () use ($actor, $bank, $payments): void {
            foreach ($payments as $payment) {
                $this->markPaid($bank, $payment);
            }

            RecordAuditEntry::run(new AuditRecord(
                event: AuditEvent::InstallmentPaidAtBranch,
                actor: $actor,
                organization: $bank,
                subject: $bank,
                after: ['payments' => array_map(fn (BranchPayment $payment): array => ['installment' => $payment->installment->reference, 'receipt' => trim($payment->receipt)], $payments)],
            ));
        });
    }

    private function markPaid(Bank $bank, BranchPayment $payment): void
    {
        $receipt = trim($payment->receipt);

        if ($receipt === '' || mb_strlen($receipt) > 32) {
            throw new CollectionRefused(CollectionRefusalReason::ReceiptRequired, ['reference' => $payment->installment->reference]);
        }

        InstallmentCollection::lockOpenBatches($payment->installment);
        $installment = Installment::query()->ofBank($bank)->with(['plan.customer', 'plan.merchant', 'plan.bank'])->lockForUpdate()->findOrFail($payment->installment->id);

        if (! $installment->awaitsRetry() && ! $installment->status instanceof Failed) {
            throw new CollectionRefused(CollectionRefusalReason::WrongStep);
        }

        InstallmentCollection::cancelPendingRetry($installment);
        InstallmentCollection::deducted($installment, DeductionMethod::Branch, $receipt);
    }
}
