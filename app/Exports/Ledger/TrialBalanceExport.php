<?php

declare(strict_types=1);

namespace App\Exports\Ledger;

use App\Data\Ledger\TrialBalance;
use App\Data\Ledger\TrialBalanceRow;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

/**
 * A book's trial balance as an Excel sheet: Arabic headings, right to left, a totals row.
 */
final class TrialBalanceExport implements FromArray, ShouldAutoSize, WithEvents, WithHeadings, WithTitle
{
    use RightToLeftSheet;

    public function __construct(private readonly TrialBalance $trialBalance) {}

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return self::arabicHeadings(['code', 'account', 'type', 'debit_total', 'credit_total', 'debit_balance', 'credit_balance']);
    }

    public function title(): string
    {
        return $this->trialBalance->asOf->setTimezone((string) config('app.display_timezone'))->toDateString();
    }

    /**
     * @return list<list<string>>
     */
    public function array(): array
    {
        $rows = array_map(fn (TrialBalanceRow $row): array => [
            $row->account->code->value,
            $row->account->name_ar,
            __("ledger.account_types.{$row->account->type->value}", locale: 'ar'),
            $row->debit->toDecimalString(),
            $row->credit->toDecimalString(),
            $row->debitBalance()->toDecimalString(),
            $row->creditBalance()->toDecimalString(),
        ], $this->trialBalance->rows);

        $rows[] = [
            '', __('ledger.export.total', locale: 'ar'), '', '', '',
            $this->trialBalance->totalDebit()->toDecimalString(),
            $this->trialBalance->totalCredit()->toDecimalString(),
        ];

        return $rows;
    }
}
