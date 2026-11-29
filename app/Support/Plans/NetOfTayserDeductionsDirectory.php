<?php

declare(strict_types=1);

namespace App\Support\Plans;

use App\Contracts\Activation\BankCustomerDirectory;
use App\Models\Bank;
use App\Models\BankCustomerRecord;
use App\Models\Customer;
use App\Models\InstallmentPlan;
use App\Support\Activation\StoredBankCustomerDirectory;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * The bank's customer file with Tayser's own installments taken out of `existing_deductions_amount`
 * (ADR 0006, Plans). Once the bank has a plan's deduction schedule, its file lists that standing
 * deduction among the account's deductions; the capacity already counts the plan through
 * CommittedObligations, so counting it again would lower the customer's limit twice.
 *
 * A plan is on the bank's file when the bank received its first deduction before the file was
 * synced, and stays there until the next sync after the plan ends. The net figure is never below
 * zero, and it is never written back: the stored record keeps the bank's raw figure.
 */
final readonly class NetOfTayserDeductionsDirectory implements BankCustomerDirectory
{
    public function __construct(private StoredBankCustomerDirectory $stored) {}

    public function find(Bank $bank, string $nationalId): ?BankCustomerRecord
    {
        $record = $this->stored->find($bank, $nationalId);
        $customer = $record === null ? null : Customer::query()->whereBelongsTo($bank)->where('national_id_hash', Customer::hashNationalId($nationalId))->first();

        if ($record === null || $customer === null) {
            return $record;
        }

        $tayser = self::onFile($customer, $bank, $record->synced_at);
        $record->setAttribute('existing_deductions_amount', max(0, $record->existing_deductions_amount - $tayser));
        $record->syncOriginalAttribute('existing_deductions_amount');

        return $record;
    }

    /**
     * The monthly amount of the customer's Tayser plans that the bank's file synced at that moment includes.
     */
    public static function onFile(Customer $customer, Bank $bank, CarbonInterface $syncedAt): int
    {
        return (int) InstallmentPlan::query()
            ->whereBelongsTo($customer)
            ->whereBelongsTo($bank)
            ->where('first_sent_to_bank_at', '<=', $syncedAt)
            ->where(fn (Builder $ended) => $ended
                ->where(fn (Builder $open) => $open->whereNull('completed_at')->whereNull('cancelled_at'))
                ->orWhere('completed_at', '>', $syncedAt)
                ->orWhere('cancelled_at', '>', $syncedAt))
            ->sum('monthly_amount');
    }
}
