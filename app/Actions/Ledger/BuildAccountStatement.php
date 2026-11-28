<?php

declare(strict_types=1);

namespace App\Actions\Ledger;

use App\Data\Ledger\AccountStatement;
use App\Data\Ledger\StatementLine;
use App\Data\Ledger\StatementQuery;
use App\Models\JournalLine;
use App\Models\User;
use App\Support\Ledger\LedgerLines;
use App\Support\Money\Lyd;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * An account statement page for the account's own organization: opening balance, the period's
 * lines in posting order with a running balance computed in the database (a window sum, so any
 * page is exact), and the closing balance. Entries and their sources are eager loaded.
 */
class BuildAccountStatement
{
    use AsAction;

    public function handle(User $actor, StatementQuery $query): AccountStatement
    {
        Gate::forUser($actor)->authorize('view', $query->account);

        $account = $query->account->loadMissing('book');
        $opening = $query->period->from === null ? ['debit' => 0, 'credit' => 0] : LedgerLines::totals($query->openingFigure());
        $period = LedgerLines::totals($query->figure());
        $openingNet = $opening['debit'] - $opening['credit'];

        return new AccountStatement(
            account: $account,
            period: $query->period,
            openingBalance: $account->balanceFrom($opening['debit'], $opening['credit']),
            periodDebit: Lyd::ofDirham($period['debit']),
            periodCredit: Lyd::ofDirham($period['credit']),
            closingBalance: $account->balanceFrom($openingNet + $period['debit'] - $period['credit'], 0),
            lines: $this->lines($query, $openingNet),
            periodFigure: $query->figure(),
        );
    }

    /**
     * @return LengthAwarePaginator<int, StatementLine>
     */
    private function lines(StatementQuery $query, int $openingNet): LengthAwarePaginator
    {
        $running = LedgerLines::matching($query->figure())
            ->addSelect('journal_entries.posted_at as entry_posted_at')
            ->selectRaw('sum(journal_lines.debit_amount - journal_lines.credit_amount) over (order by journal_entries.posted_at, journal_entries.id, journal_lines.id) as running_net');

        $page = JournalLine::query()->fromSub($running, 'journal_lines')
            ->orderBy('entry_posted_at')->orderBy('journal_entry_id')->orderBy('id')
            ->with('entry.source')
            ->paginate($query->boundedPerPage(), ['*'], 'page', max(1, $query->page));

        $rows = $page->getCollection()->map(fn (JournalLine $line): StatementLine => new StatementLine(
            $line,
            $query->account->balanceFrom($openingNet + (int) $line->getAttribute('running_net'), 0),
        ));

        return new LengthAwarePaginator($rows->values()->all(), $page->total(), $page->perPage(), $page->currentPage());
    }
}
