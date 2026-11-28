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
use App\Support\Money\Lyd;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The bank confirms a salary update (GS11-01, B-3.2 «اعتماد المرتب الجديد»), optionally with its own
 * figure, which always wins. The monthly limit is recalculated for new purchases only; existing
 * plans are unaffected. The customer is told the new available amount.
 */
class ConfirmSalaryUpdate
{
    use AsAction;

    public function handle(User $actor, SalaryUpdate $update, ?Lyd $bankSalary = null): SalaryUpdate
    {
        Gate::forUser($actor)->authorize('decideSalaryUpdate', $update->customer);

        if ($bankSalary !== null && ! $bankSalary->isGreaterThan(Lyd::zero())) {
            throw new InvalidArgumentException('The confirmed salary must be positive.');
        }

        return DB::transaction(function () use ($actor, $update, $bankSalary): SalaryUpdate {
            $locked = SalaryUpdate::query()->with('customer.bank')->lockForUpdate()->findOrFail($update->id);

            if (! $locked->isPending()) {
                throw new CustomerActionRefused(CustomerRefusalReason::SalaryUpdateDecided);
            }

            $customer = $locked->customer;
            $salary = $bankSalary ?? $locked->newSalary();
            $customer->forceFill(['bank_salary_amount' => $salary->dirham()])->save();
            $change = RecalculateCustomerAvailable::run($customer, $actor, "salary_update:{$locked->public_id}", notifyCustomer: false);

            $locked->forceFill([
                'status' => SalaryUpdateStatus::Confirmed,
                'confirmed_salary_amount' => $salary->dirham(),
                'previous_available_amount' => $change->before->dirham(),
                'new_available_amount' => $change->after->dirham(),
                'decided_at' => now(),
            ])->decidedBy()->associate($actor)->save();

            $this->audit($actor, $locked);
            NotifyCustomer::run($customer, CustomerMessage::SalaryUpdateConfirmed, ['available' => $change->after->format()]);

            return $locked;
        });
    }

    private function audit(User $actor, SalaryUpdate $update): void
    {
        RecordAuditEntry::run(new AuditRecord(
            event: AuditEvent::SalaryUpdateConfirmed,
            actor: $actor,
            organization: $update->customer->bank,
            subject: $update,
            before: ['salary_amount' => $update->previous_salary_amount, 'available_amount' => $update->previous_available_amount],
            after: ['salary_amount' => $update->confirmed_salary_amount, 'available_amount' => $update->new_available_amount],
        ));
    }
}
