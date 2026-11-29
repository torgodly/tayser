<?php

declare(strict_types=1);

namespace App\Exports\Deductions;

use App\Exports\Ledger\RightToLeftSheet;
use App\Models\DeductionAttempt;
use App\Models\DeductionBatch;
use App\Support\Deductions\DeductionCalendar;
use App\Support\Deductions\DeductionFileColumns;
use Generator;
use Maatwebsite\Excel\Concerns\FromGenerator;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

/**
 * The monthly deduction file for a manual bank (R3.2): each customer, the amount to deduct and the
 * merchant it goes to, one row per installment, with empty result columns the bank fills in and
 * uploads back. Amounts are plain decimals; rows are read in chunks of 500.
 */
final class DeductionFileExport implements FromGenerator, ShouldAutoSize, WithEvents, WithHeadings, WithTitle
{
    use RightToLeftSheet;

    public function __construct(private readonly DeductionBatch $batch) {}

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return DeductionFileColumns::EXPORTED;
    }

    public function title(): string
    {
        return $this->batch->reference;
    }

    public function generator(): Generator
    {
        $date = $this->batch->isRetry()
            ? DeductionCalendar::retryDate($this->batch->bank, $this->batch->month)
            : DeductionCalendar::deductionDate($this->batch->bank, $this->batch->month);
        $attempts = $this->batch->attempts()->with(['installment.plan.customer', 'installment.plan.merchant'])->orderBy('id')->lazy(500);

        /** @var DeductionAttempt $attempt */
        foreach ($attempts as $attempt) {
            $plan = $attempt->installment->plan;

            yield [
                $attempt->installment->reference,
                (string) $plan->customer->account_number,
                $plan->customer->name,
                $attempt->amount()->toDecimalString(),
                $plan->merchant->trade_name,
                $date->toDateString(),
                '',
                '',
                '',
            ];
        }
    }
}
