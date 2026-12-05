<?php

declare(strict_types=1);

namespace App\Exports\Transfers;

use App\Exports\Ledger\RightToLeftSheet;
use App\Models\Installment;
use App\Models\MerchantTransfer;
use App\Support\Deductions\DeductionCalendar;
use App\Support\Money\Lyd;
use Generator;
use Maatwebsite\Excel\Concerns\FromGenerator;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

/**
 * One transfer's statement («تحميل كشف التحويل · Excel», MW-6.3): every installment it pays, with the order, the
 * customer (abbreviated), its number and month, amount, how it was collected and when. Read in chunks.
 */
final class TransferStatementExport implements FromGenerator, ShouldAutoSize, WithEvents, WithHeadings, WithTitle
{
    use RightToLeftSheet;

    public function __construct(private readonly MerchantTransfer $transfer) {}

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return array_map(fn (string $key): string => __("collections.export.statement.{$key}", locale: 'ar'), [
            'order', 'customer', 'sequence', 'month', 'amount', 'method', 'deducted_at',
        ]);
    }

    public function title(): string
    {
        return __('collections.export.statement.title', locale: 'ar');
    }

    public function generator(): Generator
    {
        /** @var Installment $installment */
        foreach ($this->transfer->installments()->with(['plan.customer', 'plan.order'])->orderBy('id')->lazy(500) as $installment) {
            yield [
                $installment->plan->order->reference,
                $installment->plan->customer->shopperDisplayName(),
                $installment->sequence.' / '.$installment->plan->months,
                $installment->due_month->format('Y-m'),
                Lyd::ofDirham($installment->amount)->toDecimalString(),
                $installment->deduction_method === null ? '' : __('collections.enums.deduction_method.'.$installment->deduction_method->value, locale: 'ar'),
                $installment->deducted_at === null ? '' : DeductionCalendar::today($installment->deducted_at)->toDateString(),
            ];
        }
    }
}
