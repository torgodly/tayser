<?php

declare(strict_types=1);

namespace App\Exports\Ledger;

use App\Data\Ledger\LedgerFigure;
use App\Data\Ledger\LedgerPeriod;
use App\Models\JournalLine;
use App\Models\LedgerAccount;
use App\Support\Ledger\LedgerLines;
use App\Support\Money\Lyd;
use Generator;
use Maatwebsite\Excel\Concerns\FromGenerator;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

/**
 * An account statement as an Excel sheet (MW-7.6, B-8.2, A-7.3): Arabic headings, right to left,
 * the balance brought forward, then every line of the period with its running balance. Lines are
 * read in chunks of 500 with their entries, so a long period never loads at once.
 */
final class AccountStatementExport implements FromGenerator, ShouldAutoSize, WithEvents, WithHeadings, WithTitle
{
    use RightToLeftSheet;

    public function __construct(
        private readonly LedgerAccount $account,
        private readonly LedgerPeriod $period,
        private readonly Lyd $openingBalance,
    ) {}

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return self::arabicHeadings(['date', 'voucher', 'event', 'description', 'debit', 'credit', 'balance']);
    }

    public function title(): string
    {
        return $this->account->code->value;
    }

    public function generator(): Generator
    {
        yield ['', '', __('ledger.export.opening_balance', locale: 'ar'), '', '', '', $this->openingBalance->toDecimalString()];

        $balance = $this->openingBalance;
        $lines = LedgerLines::matching(new LedgerFigure($this->account->book, [$this->account->code], $this->period))
            ->orderBy('journal_entries.posted_at')->orderBy('journal_entries.id')->orderBy('journal_lines.id')
            ->with('entry')
            ->lazy(500);

        /** @var JournalLine $line */
        foreach ($lines as $line) {
            $balance = $balance->plus($this->account->balanceFrom($line->debit_amount, $line->credit_amount));

            yield [
                $line->entry->posted_at->setTimezone(LedgerPeriod::businessTimezone())->toDateString(),
                $line->entry->reference(),
                $line->entry->event_type->memo(),
                $line->description ?? $line->entry->memo,
                $line->debit()->toDecimalString(),
                $line->credit()->toDecimalString(),
                $balance->toDecimalString(),
            ];
        }
    }
}
