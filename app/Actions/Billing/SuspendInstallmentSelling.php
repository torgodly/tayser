<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Enums\Billing\BillingMessage;
use App\Enums\Governance\AuditEvent;
use App\Models\ApprovalRequest;
use App\Models\Merchant;
use App\Models\User;
use App\Support\Billing\BillingAudit;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Applies an approved dunning suspension inside the decision's transaction (rules.md R5.6): the
 * store keeps selling for cash, but checkout and in-store sales offer no installments while
 * `installment_selling_suspended_at` is set (Catalog and Orders read it). The owner is texted; paying
 * every overdue invoice lifts it (RestoreInstallmentSelling).
 */
class SuspendInstallmentSelling
{
    use AsAction;

    public function handle(Merchant $lockedMerchant, User $approver, ApprovalRequest $approval): Merchant
    {
        $lockedMerchant->forceFill(['installment_selling_suspended_at' => now()])->save();

        BillingAudit::record(
            AuditEvent::InstallmentSellingSuspended,
            $approver,
            $lockedMerchant,
            before: ['installment_selling_suspended_at' => null],
            after: ['installment_selling_suspended_at' => $lockedMerchant->installment_selling_suspended_at?->toIso8601String(), 'approval' => $approval->public_id],
            reason: $approval->reason,
        );
        NotifyBillingOwners::run($lockedMerchant, BillingMessage::InstallmentSellingSuspended, subject: ['approval' => $approval->public_id]);

        return $lockedMerchant;
    }
}
