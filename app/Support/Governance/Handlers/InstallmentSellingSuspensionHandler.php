<?php

declare(strict_types=1);

namespace App\Support\Governance\Handlers;

use App\Actions\Billing\SuspendInstallmentSelling;
use App\Data\Billing\InstallmentSellingSuspension;
use App\Enums\Billing\BillingRefusalReason;
use App\Enums\Identity\Permissions\AdminPermission;
use App\Exceptions\Billing\BillingRefused;
use App\Models\ApprovalRequest;
use App\Models\Merchant;
use App\Models\TayserInvoice;
use App\Models\User;
use App\States\Billing\Overdue;
use App\Support\Billing\BillingCalendar;
use App\Support\Governance\ApprovalHandler;
use App\Support\Governance\ApprovalPayload;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * Suspending a store's installment selling for an unpaid share invoice (rules.md R5.6, GS8-04
 * «الإيقاف بموافقة ثانية»): Tayser finance proposes, the general manager approves. Valid only while
 * the store still sells on installments and the invoice is overdue past the suspension date;
 * checked again when the approval applies, so a store that paid meanwhile is not suspended.
 */
final readonly class InstallmentSellingSuspensionHandler extends MerchantApprovalHandler implements ApprovalHandler
{
    public function __construct(private BillingCalendar $calendar) {}

    public function payloadFrom(array $stored): ApprovalPayload
    {
        return InstallmentSellingSuspension::fromArray($stored);
    }

    protected function proposePermission(): AdminPermission
    {
        return AdminPermission::FinanceManage;
    }

    protected function approvePermission(): AdminPermission
    {
        return AdminPermission::InstallmentSuspensionApprove;
    }

    public function currentValues(ApprovalPayload $payload, ?Model $subject): array
    {
        return ['installment_selling_suspended_at' => $this->merchant($subject)->installment_selling_suspended_at?->toIso8601String()];
    }

    public function validate(ApprovalPayload $payload, ?Model $subject): void
    {
        $merchant = $this->merchant($subject);

        if (! $merchant->sellsOnInstallments()) {
            throw new BillingRefused(BillingRefusalReason::AlreadySuspended);
        }

        $invoice = $merchant->tayserInvoices()->where('public_id', $this->change($payload)->invoicePublicId)->first();

        if (! $invoice instanceof TayserInvoice || ! $invoice->status instanceof Overdue
            || BillingCalendar::today()->lessThan($this->calendar->suspensionFrom($invoice->period()))) {
            throw new BillingRefused(BillingRefusalReason::NotOverdueEnough);
        }
    }

    public function apply(ApprovalRequest $request, User $approver): void
    {
        $merchant = Merchant::query()->lockForUpdate()->findOrFail($this->merchant($request->subject)->id);
        $this->validate($request->proposedChange(), $merchant);

        SuspendInstallmentSelling::run($merchant, $approver, $request);
    }

    private function change(ApprovalPayload $payload): InstallmentSellingSuspension
    {
        return $payload instanceof InstallmentSellingSuspension ? $payload : throw new InvalidArgumentException('Expected an installment selling suspension.');
    }
}
