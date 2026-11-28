<?php

declare(strict_types=1);

namespace App\Support\Ledger;

use App\Data\Ledger\LedgerFigure;
use App\Data\Ledger\LedgerPeriod;
use App\Enums\Ledger\LedgerAccountCode;
use App\Enums\Ledger\LedgerEventType;
use App\Models\JournalLine;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * The one query every ledger read model filters journal lines with: by book, accounts, posting
 * period, counterparty and event type. A reversal counts with the event it reverses, so a
 * reversed payment no longer counts as paid.
 */
final class LedgerLines
{
    /**
     * Lines joined to their entry (`journal_entries`) and account (`ledger_accounts`).
     *
     * @return Builder<JournalLine>
     */
    public static function matching(LedgerFigure $figure): Builder
    {
        $query = JournalLine::query()
            ->select('journal_lines.*')
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->join('ledger_accounts', 'ledger_accounts.id', '=', 'journal_lines.ledger_account_id')
            ->where('journal_entries.book_id', $figure->book->getKey())
            ->whereIn('ledger_accounts.code', array_map(fn (LedgerAccountCode $code): string => $code->value, $figure->accounts));

        self::within($query, $figure->period);

        if ($figure->counterparty !== null) {
            $query->where('journal_lines.counterparty_type', $figure->counterparty->getMorphClass())
                ->where('journal_lines.counterparty_id', $figure->counterparty->getKey());
        }

        if ($figure->events !== []) {
            $events = array_map(fn (LedgerEventType $event): string => $event->value, $figure->events);
            $query->leftJoin('journal_entries as reversed_entries', 'reversed_entries.id', '=', 'journal_entries.reversal_of_id')
                ->where(fn (Builder $matching) => $matching->whereIn('journal_entries.event_type', $events)
                    ->orWhereIn('reversed_entries.event_type', $events));
        }

        return $query;
    }

    /**
     * Debit and credit totals of the matching lines, in dirham.
     *
     * @return array{debit: int, credit: int}
     */
    public static function totals(LedgerFigure $figure): array
    {
        $row = self::matching($figure)->toBase()->select([])
            ->selectRaw('coalesce(sum(journal_lines.debit_amount), 0) as debit, coalesce(sum(journal_lines.credit_amount), 0) as credit')
            ->first();

        return ['debit' => (int) ($row->debit ?? 0), 'credit' => (int) ($row->credit ?? 0)];
    }

    /**
     * @param  Builder<JournalLine>|QueryBuilder  $query
     */
    public static function within(Builder|QueryBuilder $query, LedgerPeriod $period): void
    {
        if ($period->from !== null) {
            $query->where('journal_entries.posted_at', '>=', $period->from->utc());
        }

        if ($period->until !== null) {
            $query->where('journal_entries.posted_at', '<', $period->until->utc());
        }
    }
}
