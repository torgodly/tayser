<?php

declare(strict_types=1);

namespace App\Actions\LimitIncrease;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Enums\Governance\ApprovalStatus;
use App\Enums\Governance\AuditEvent;
use App\Events\Customers\CustomerSuspended;
use App\Models\ApprovalRequest;
use App\Models\Customer;
use App\Models\LimitIncreaseRequest;
use App\States\LimitIncrease\AwaitingCustomer;
use App\States\LimitIncrease\LimitIncreaseStatus;
use App\States\LimitIncrease\Withdrawn;
use App\Support\LimitIncrease\LimitIncreaseAudit;
use App\Support\LimitIncrease\LockedLimitIncrease;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The bank suspended a customer (B-3.3): every open limit request of the customer, at any store
 * and step, is closed as withdrawn by the system, so no officer approves a raise for a suspended
 * account. A recommendation waiting for the manager is cancelled with it (its handler's cancel hook
 * is not run: the request is closed, not returned to the officer). No 30-day block follows; the
 * customer was already told of the suspension by the bank. Each request is re-checked under its
 * lock, pending approval first (the approvals engine's lock order). Returns the number closed.
 */
class CancelLimitIncreasesOfSuspendedCustomer
{
    use AsAction;

    public function handle(Customer $customer): int
    {
        $closed = 0;

        $customer->limitIncreaseRequests()->open()->lazyById()->each(function (LimitIncreaseRequest $request) use (&$closed): void {
            $closed += DB::transaction(fn (): int => $this->close($request) ? 1 : 0);
        });

        return $closed;
    }

    public function asListener(CustomerSuspended $event): void
    {
        $this->handle($event->customer);
    }

    private function close(LimitIncreaseRequest $request): bool
    {
        $pending = $request->approvalRequests()->pending()->orderBy('id')->lockForUpdate()->get();
        $locked = LockedLimitIncrease::lock($request);

        if (! in_array($locked->status->getValue(), LimitIncreaseStatus::openValues(), true)) {
            return false;
        }

        $from = $locked->status->getValue();
        $locked->forceFill(['closed_at' => now()]);
        $locked->status->transitionTo(Withdrawn::class);
        $log = $from === AwaitingCustomer::$name ? $locked->merchant : $locked->bank;
        LimitIncreaseAudit::record(AuditEvent::LimitIncreaseWithdrawn, null, $locked, $log, $from, 'customer_suspended');

        $pending->each(function (ApprovalRequest $approval) use ($locked): void {
            $approval->forceFill(['status' => ApprovalStatus::Cancelled, 'decided_at' => now()])->save();
            RecordAuditEntry::run(new AuditRecord(
                event: AuditEvent::ApprovalCancelled,
                actor: null,
                organization: $locked->bank,
                subject: $approval,
                reason: 'customer_suspended',
                before: ['status' => ApprovalStatus::Pending->value],
                after: ['status' => ApprovalStatus::Cancelled->value],
            ));
        });

        return true;
    }
}
