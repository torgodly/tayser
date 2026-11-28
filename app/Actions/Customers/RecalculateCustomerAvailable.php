<?php

declare(strict_types=1);

namespace App\Actions\Customers;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Customers\AvailableChange;
use App\Data\Governance\AuditRecord;
use App\Enums\Customers\CustomerMessage;
use App\Enums\Governance\AuditEvent;
use App\Models\Customer;
use App\Models\User;
use App\Support\Customers\MonthlyCapacityFormula;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Recomputes the customer's monthly limit from the bank's salary, the bank's current limit policy
 * and the deductions already on the account, inside the caller's transaction. A change is audited
 * and the customer is told the new amount unless the caller sends its own message. Customers without a bank salary are left alone.
 */
class RecalculateCustomerAvailable
{
    use AsAction;

    public function handle(Customer $customer, ?User $actor, string $reason, bool $notifyCustomer = true): AvailableChange
    {
        $before = $customer->monthlyLimit();
        $salary = $customer->bankSalary();

        if ($salary === null || $customer->bank === null || ! $customer->status->keepsCapacity()) {
            return new AvailableChange($before, $before);
        }

        $after = MonthlyCapacityFormula::forBank($customer->bank, $salary, $customer->existingDeductions(), $customer->limit_ratio_bps);
        $change = new AvailableChange($before, $after);

        if ($change->changed()) {
            $customer->forceFill(['available_amount' => $after->dirham()])->save();
            RecordAuditEntry::run(new AuditRecord(
                event: AuditEvent::CustomerAvailableRecalculated,
                actor: $actor,
                organization: $customer->bank,
                subject: $customer,
                reason: $reason,
                before: ['available_amount' => $before->dirham()],
                after: ['available_amount' => $after->dirham()],
            ));
            if ($notifyCustomer) {
                NotifyCustomer::run($customer, CustomerMessage::AvailableChanged, ['available' => $after->format()]);
            }
        }

        return $change;
    }
}
