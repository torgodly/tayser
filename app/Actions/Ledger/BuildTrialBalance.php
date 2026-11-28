<?php

declare(strict_types=1);

namespace App\Actions\Ledger;

use App\Data\Ledger\LedgerPeriod;
use App\Data\Ledger\TrialBalance;
use App\Data\Ledger\TrialBalanceRow;
use App\Models\Bank;
use App\Models\JournalLine;
use App\Models\LedgerAccount;
use App\Models\Merchant;
use App\Models\TayserOrganization;
use App\Models\User;
use App\Support\Ledger\LedgerLines;
use App\Support\Money\Lyd;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The trial balance of the actor's own book before `asOf`: every account of its chart with its
 * debit and credit totals, in two queries whatever the volume.
 */
class BuildTrialBalance
{
    use AsAction;

    public function handle(User $actor, Merchant|Bank|TayserOrganization $book, ?CarbonImmutable $asOf = null): TrialBalance
    {
        Gate::forUser($actor)->authorize('viewBook', [LedgerAccount::class, $book]);

        $asOf ??= CarbonImmutable::now();
        $accounts = OpenLedgerBook::run($book);

        $query = JournalLine::query()->toBase()
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->where('journal_entries.book_id', $book->getKey())
            ->groupBy('journal_lines.ledger_account_id')
            ->selectRaw('journal_lines.ledger_account_id as account_id, sum(journal_lines.debit_amount) as debit, sum(journal_lines.credit_amount) as credit');
        LedgerLines::within($query, LedgerPeriod::before($asOf));
        $totals = $query->get()->keyBy('account_id');

        $rows = array_map(function (LedgerAccount $account) use ($totals): TrialBalanceRow {
            $total = $totals->get($account->id);

            return new TrialBalanceRow(
                $account,
                Lyd::ofDirham((int) ($total->debit ?? 0)),
                Lyd::ofDirham((int) ($total->credit ?? 0)),
            );
        }, $accounts);

        return new TrialBalance($book, $asOf, $rows);
    }
}
