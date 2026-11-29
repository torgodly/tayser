<?php

declare(strict_types=1);

namespace App\Actions\Risk;

use App\Actions\Customers\NotifyCustomer;
use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Enums\Deductions\CollectionMessage;
use App\Enums\Governance\AuditEvent;
use App\Enums\Risk\RiskFlagStatus;
use App\Models\Customer;
use App\Models\RiskFlag;
use App\Models\User;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Applies an approved flag lift (GS7-04): the flag is lifted under the approver's name and, when no
 * other flag of the same kind remains, the customer may buy on installments again and is told so.
 * Runs inside the approval's transaction; failures are counted again from this moment.
 */
class LiftRiskFlag
{
    use AsAction;

    public function handle(RiskFlag $flag, User $approver): RiskFlag
    {
        $customer = Customer::query()->lockForUpdate()->findOrFail($flag->customer_id);
        $locked = RiskFlag::query()->lockForUpdate()->findOrFail($flag->id);

        $before = $locked->status;
        $locked->forceFill(['status' => RiskFlagStatus::Lifted, 'lifted_at' => now()])->liftedBy()->associate($approver)->save();

        $stillFlagged = $customer->riskFlags()->raised()->where('type', $locked->type)->exists();

        if (! $stillFlagged && $customer->purchase_blocked_reason === $locked->type->value) {
            $customer->forceFill(['purchase_blocked_reason' => null])->save();
            NotifyCustomer::run($customer, CollectionMessage::PurchasesResumed);
        }

        RecordAuditEntry::run(new AuditRecord(
            event: AuditEvent::CustomerFlagLifted,
            actor: $approver,
            organization: $approver->organization,
            subject: $locked,
            before: ['status' => $before->value],
            after: ['status' => RiskFlagStatus::Lifted->value],
        ));

        return $locked;
    }
}
