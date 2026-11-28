<?php

declare(strict_types=1);

namespace App\Actions\Customers;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Enums\Customers\CustomerRefusalReason;
use App\Enums\Customers\SalaryUpdateSource;
use App\Enums\Customers\SalaryUpdateStatus;
use App\Enums\Governance\AuditEvent;
use App\Exceptions\Customers\CustomerActionRefused;
use App\Models\Customer;
use App\Models\SalaryUpdate;
use App\Support\Money\Lyd;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Records a new salary for the bank to confirm: the customer updates it in the app (GS11-01), or
 * the bank's monthly salary file reports a change (B-3.2). One update waits at a time; nothing
 * changes until the bank confirms.
 */
class RequestSalaryUpdate
{
    use AsAction;

    public function handle(Customer $customer, Lyd $newSalary, SalaryUpdateSource $source = SalaryUpdateSource::Customer): SalaryUpdate
    {
        if (! $newSalary->isGreaterThan(Lyd::zero())) {
            throw new InvalidArgumentException('The new salary must be positive.');
        }

        if (! $customer->status->keepsCapacity() || $customer->bank === null) {
            throw new CustomerActionRefused(CustomerRefusalReason::NotActive);
        }

        if ($customer->bankSalary()?->equals($newSalary) === true) {
            throw new CustomerActionRefused(CustomerRefusalReason::SalaryUnchanged);
        }

        try {
            return DB::transaction(fn (): SalaryUpdate => $this->record($customer, $newSalary, $source));
        } catch (UniqueConstraintViolationException) {
            throw new CustomerActionRefused(CustomerRefusalReason::SalaryUpdatePending);
        }
    }

    private function record(Customer $customer, Lyd $newSalary, SalaryUpdateSource $source): SalaryUpdate
    {
        $update = new SalaryUpdate([
            'source' => $source,
            'status' => SalaryUpdateStatus::Pending,
            'previous_salary_amount' => $customer->bank_salary_amount,
            'new_salary_amount' => $newSalary->dirham(),
        ]);
        $update->customer()->associate($customer)->save();

        RecordAuditEntry::run(new AuditRecord(
            event: AuditEvent::SalaryUpdateRequested,
            actor: null,
            organization: $customer->bank,
            subject: $update,
            before: ['salary_amount' => $customer->bank_salary_amount],
            after: ['salary_amount' => $newSalary->dirham(), 'source' => $source->value],
        ));

        return $update;
    }
}
