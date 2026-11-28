<?php

declare(strict_types=1);

namespace App\Actions\Customers;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Enums\Customers\CustomerMessage;
use App\Enums\Customers\CustomerRefusalReason;
use App\Enums\Governance\AuditEvent;
use App\Exceptions\Customers\CustomerActionRefused;
use App\Models\Customer;
use App\Models\User;
use App\States\Customers\Active;
use App\States\Customers\Suspended;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The bank reactivates a suspended customer once the cause is gone (B3-06): they can buy again with
 * the monthly limit computed from their salary under the bank's current policy.
 */
class ReinstateCustomer
{
    use AsAction;

    public const int MIN_REASON_LENGTH = 5;

    public function handle(User $actor, Customer $customer, string $reason): Customer
    {
        Gate::forUser($actor)->authorize('reinstate', $customer);
        $reason = trim($reason);

        if (mb_strlen($reason) < self::MIN_REASON_LENGTH) {
            throw new CustomerActionRefused(CustomerRefusalReason::NoteRequired);
        }

        return DB::transaction(function () use ($actor, $customer, $reason): Customer {
            $locked = Customer::query()->with('bank')->lockForUpdate()->findOrFail($customer->id);

            if (! $locked->status instanceof Suspended) {
                throw new CustomerActionRefused(CustomerRefusalReason::NotSuspended);
            }

            $previousReason = $locked->suspension_reason?->value;
            $locked->forceFill(['suspension_reason' => null, 'suspension_note' => null, 'suspended_at' => null, 'suspended_by_id' => null]);
            $locked->status->transitionTo(Active::class);
            $change = RecalculateCustomerAvailable::run($locked, $actor, 'reinstated', notifyCustomer: false);

            RecordAuditEntry::run(new AuditRecord(
                event: AuditEvent::CustomerReinstated,
                actor: $actor,
                organization: $locked->bank,
                subject: $locked,
                reason: $reason,
                before: ['status' => Suspended::$name, 'suspension_reason' => $previousReason],
                after: ['status' => Active::$name, 'available_amount' => $change->after->dirham()],
            ));
            NotifyCustomer::run($locked, CustomerMessage::Reinstated, ['available' => $change->after->format()]);

            return $locked;
        });
    }
}
