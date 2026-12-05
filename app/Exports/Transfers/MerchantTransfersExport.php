<?php

declare(strict_types=1);

namespace App\Exports\Transfers;

use App\Exports\Ledger\RightToLeftSheet;
use App\Models\Merchant;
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
 * The store's bank transfers as an Excel sheet («تصدير», MW-6.3): reference, deduction month, transfer day, amount,
 * installment count, the bank's reference, status and the day it arrived. Newest first.
 */
final class MerchantTransfersExport implements FromGenerator, ShouldAutoSize, WithEvents, WithHeadings, WithTitle
{
    use RightToLeftSheet;

    public function __construct(private readonly Merchant $merchant) {}

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return array_map(fn (string $key): string => __("collections.export.transfers.{$key}", locale: 'ar'), [
            'reference', 'month', 'scheduled_on', 'amount', 'count', 'bank_reference', 'status', 'received_at',
        ]);
    }

    public function title(): string
    {
        return __('collections.export.transfers.title', locale: 'ar');
    }

    public function generator(): Generator
    {
        /** @var MerchantTransfer $transfer */
        foreach ($this->merchant->merchantTransfers()->orderByDesc('month')->orderByDesc('id')->lazy(200) as $transfer) {
            yield [
                $transfer->reference(),
                $transfer->month->format('Y-m'),
                $transfer->scheduled_on->toDateString(),
                Lyd::ofDirham($transfer->amount)->toDecimalString(),
                $transfer->installment_count,
                $transfer->bank_reference ?? '',
                __('collections.enums.merchant_transfer_status.'.$transfer->status->getValue(), locale: 'ar'),
                $transfer->received_at === null ? '' : DeductionCalendar::today($transfer->received_at)->toDateString(),
            ];
        }
    }
}
