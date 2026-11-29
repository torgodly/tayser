<?php

declare(strict_types=1);

namespace App\Exports\Billing;

use App\Data\Billing\FinanceExportRequest;
use App\Exports\Ledger\RightToLeftSheet;
use App\Models\MerchantPayment;
use App\Support\Money\Lyd;
use Generator;
use Maatwebsite\Excel\Concerns\FromGenerator;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

/**
 * Payments of Tayser's share paid in a period as an Excel sheet (MW-7.3, MW-7.6, A-7.3 «والدفعات»):
 * reference, method, status and invoice, amounts as plain decimals. Read in chunks of 500.
 */
final class MerchantPaymentsExport implements FromGenerator, ShouldAutoSize, WithEvents, WithHeadings, WithTitle
{
    use RightToLeftSheet;

    public function __construct(private readonly FinanceExportRequest $request) {}

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return array_map(fn (string $key): string => __("billing.export.{$key}", locale: 'ar'), [
            'paid_on', 'merchant', 'amount', 'method', 'reference', 'invoice', 'status', 'allocated',
        ]);
    }

    public function title(): string
    {
        return __('billing.enums.finance_export_type.payments', locale: 'ar');
    }

    public function generator(): Generator
    {
        $payments = MerchantPayment::query()
            ->when($this->request->merchant !== null, fn ($query) => $query->whereBelongsTo($this->request->merchant))
            ->where('paid_on', '>=', $this->request->from->toDateString())
            ->where('paid_on', '<', $this->request->until->addDay()->toDateString())
            ->with(['merchant', 'invoice'])->orderBy('paid_on')->orderBy('id')->lazy(500);

        /** @var MerchantPayment $payment */
        foreach ($payments as $payment) {
            yield [
                $payment->paid_on->toDateString(),
                $payment->merchant->trade_name,
                $payment->amount()->toDecimalString(),
                $payment->method->label('ar'),
                (string) $payment->reference,
                (string) $payment->invoice?->reference,
                $payment->status->label('ar'),
                Lyd::ofDirham($payment->allocated_amount)->toDecimalString(),
            ];
        }
    }
}
