<?php

declare(strict_types=1);

namespace App\Exports\Billing;

use App\Data\Billing\FinanceExportRequest;
use App\Exports\Ledger\RightToLeftSheet;
use App\Models\TayserInvoice;
use App\Support\Money\Lyd;
use Generator;
use Maatwebsite\Excel\Concerns\FromGenerator;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

/**
 * Share invoices billed in a period as an Excel sheet (MW-7.6, A-7.3 «كل الفواتير»): Arabic headings,
 * right to left, amounts as plain decimals. Read in chunks of 500 with their stores.
 */
final class ShareInvoicesExport implements FromGenerator, ShouldAutoSize, WithEvents, WithHeadings, WithTitle
{
    use RightToLeftSheet;

    public function __construct(private readonly FinanceExportRequest $request) {}

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return array_map(fn (string $key): string => __("billing.export.{$key}", locale: 'ar'), [
            'invoice', 'merchant', 'month', 'installment_base', 'installment_share', 'cash_base', 'cash_share', 'total', 'paid', 'remaining', 'due_on', 'status',
        ]);
    }

    public function title(): string
    {
        return __('billing.enums.finance_export_type.invoices', locale: 'ar');
    }

    public function generator(): Generator
    {
        $invoices = TayserInvoice::query()->billed()
            ->when($this->request->merchant !== null, fn ($query) => $query->whereBelongsTo($this->request->merchant))
            ->where('period_start', '>=', $this->request->from->toDateString())
            ->where('period_start', '<', $this->request->until->addDay()->toDateString())
            ->with('merchant')->orderBy('period_start')->orderBy('id')->lazy(500);

        /** @var TayserInvoice $invoice */
        foreach ($invoices as $invoice) {
            yield [
                $invoice->reference,
                $invoice->merchant->trade_name,
                $invoice->period_start->format('Y-m'),
                Lyd::ofDirham($invoice->installment_base_amount)->toDecimalString(),
                Lyd::ofDirham($invoice->installment_share_amount)->toDecimalString(),
                Lyd::ofDirham($invoice->cash_base_amount)->toDecimalString(),
                Lyd::ofDirham($invoice->cash_share_amount)->toDecimalString(),
                $invoice->total()->toDecimalString(),
                $invoice->paid()->toDecimalString(),
                $invoice->remaining()->toDecimalString(),
                $invoice->due_on->toDateString(),
                $invoice->status->label('ar'),
            ];
        }
    }
}
