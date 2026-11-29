<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Enums\Billing\BillingMessage;
use App\Enums\Governance\AuditEvent;
use App\Models\Merchant;
use App\Models\User;
use App\Support\Billing\BillingAudit;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Lifts the dunning suspension of installment selling once the store has paid every overdue
 * invoice (rules.md R5.6 «لين يسدد»). Automatic: it runs when a payment settles the last overdue
 * invoice, inside that payment's transaction with the merchant row locked, and texts the owner.
 * A store that sells on installments already is left as it is.
 */
class RestoreInstallmentSelling
{
    use AsAction;

    public function handle(Merchant $lockedMerchant, ?User $actor = null): Merchant
    {
        if ($lockedMerchant->sellsOnInstallments()) {
            return $lockedMerchant;
        }

        $suspendedAt = $lockedMerchant->installment_selling_suspended_at;
        $lockedMerchant->forceFill(['installment_selling_suspended_at' => null])->save();

        BillingAudit::record(
            AuditEvent::InstallmentSellingRestored,
            $actor,
            $lockedMerchant,
            before: ['installment_selling_suspended_at' => $suspendedAt?->toIso8601String()],
            after: ['installment_selling_suspended_at' => null],
            reason: 'overdue_invoices_settled',
        );
        NotifyBillingOwners::run($lockedMerchant, BillingMessage::InstallmentSellingRestored);

        return $lockedMerchant;
    }
}
