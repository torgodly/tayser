<?php

declare(strict_types=1);

namespace App\Actions\Ledger;

use App\Data\Ledger\LedgerFigure;
use App\Data\Ledger\StatementQuery;
use App\Data\Ledger\TracedFigure;
use App\Models\LedgerAccount;
use App\Models\User;
use App\Support\Ledger\LedgerLines;
use App\Support\Money\Lyd;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Answers "where does this number come from?" (rules.md R8.5): resolves a statement figure to the
 * journal lines behind it, with each line's entry, voucher and business source, in the actor's
 * own book only.
 */
class TraceLedgerFigure
{
    use AsAction;

    public function handle(User $actor, LedgerFigure $figure, int $page = 1, int $perPage = 50): TracedFigure
    {
        Gate::forUser($actor)->authorize('viewBook', [LedgerAccount::class, $figure->book]);

        $totals = LedgerLines::totals($figure);
        $lines = LedgerLines::matching($figure)
            ->orderBy('journal_entries.posted_at')->orderBy('journal_lines.id')
            ->with(['entry.source', 'account'])
            ->paginate(max(1, min($perPage, StatementQuery::MAX_PER_PAGE)), ['journal_lines.*'], 'page', max(1, $page));

        return new TracedFigure($figure, Lyd::ofDirham($totals['debit']), Lyd::ofDirham($totals['credit']), $lines);
    }
}
