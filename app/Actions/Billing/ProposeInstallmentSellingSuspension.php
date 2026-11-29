<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Actions\Governance\RequestApproval;
use App\Data\Billing\InstallmentSellingSuspension;
use App\Models\ApprovalRequest;
use App\Models\Merchant;
use App\Models\TayserInvoice;
use App\Models\User;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Tayser finance proposes suspending a store's installment selling for an invoice still unpaid
 * `dunning_suspend_days` after its month (GS8-04, A-7.1 «بعد 30 يوم يُقترح الإيقاف»), usually after
 * the dunning run suggested it. The general manager decides it in the approvals inbox.
 */
class ProposeInstallmentSellingSuspension
{
    use AsAction;

    public function handle(User $actor, TayserInvoice $invoice, string $reason): ApprovalRequest
    {
        return RequestApproval::run($actor, new InstallmentSellingSuspension($invoice->public_id), $reason, Merchant::query()->findOrFail($invoice->merchant_id));
    }
}
