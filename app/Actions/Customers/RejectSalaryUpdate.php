<?php

declare(strict_types=1);

namespace App\Actions\Customers;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Enums\Customers\CustomerMessage;
use App\Enums\Customers\CustomerRefusalReason;
use App\Enums\Customers\SalaryUpdateStatus;
use App\Enums\Governance\AuditEvent;
use App\Exceptions\Customers\CustomerActionRefused;
use App\Models\SalaryUpdate;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The bank keeps the previous salary and documents why (B-3.2 «إبقاء السابق وتوثيق السبب»); the
 * monthly limit does not change and the customer is told.
 */
class RejectSalaryUpdate
{
    use AsAction;

    public const int MIN_REASON_LENGTH = 5;

    public function handle(User $actor, SalaryUpdate $update, string $reason): SalaryUpdate
    {
        Gate::forUser($actor)->authorize('decideSalaryUpdate', $update->customer);
        $reason = trim($reason);

        if (mb_strlen($reason) < self::MIN_REASON_LENGTH) {
            throw new CustomerActionRefused(CustomerRefusalReason::NoteRequired);
        }

        return DB::transaction(function () use ($actor, $update, $reason): SalaryUpdate {
            $locked = SalaryUpdate::query()->with('customer.bank')->lockForUpdate()->findOrFail($update->id);

            if (! $locked->isPending()) {
                throw new CustomerActionRefused(CustomerRefusalReason::SalaryUpdateDecided);
            }

            $locked->forceFill(['status' => SalaryUpdateStatus::Rejected, 'decision_reason' => $reason, 'decided_at' => now()])
                ->decidedBy()->associate($actor)->save();

            RecordAuditEntry::run(new AuditRecord(
                event: AuditEvent::SalaryUpdateRejected,
                actor: $actor,
                organization: $locked->customer->bank,
                subject: $locked,
                reason: $reason,
                before: ['status' => SalaryUpdateStatus::Pending->value],
                after: ['status' => SalaryUpdateStatus::Rejected->value],
            ));
            NotifyCustomer::run($locked->customer, CustomerMessage::SalaryUpdateRejected);

            return $locked;
        });
    }
}
