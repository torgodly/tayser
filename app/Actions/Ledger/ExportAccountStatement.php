<?php

declare(strict_types=1);

namespace App\Actions\Ledger;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Data\Ledger\LedgerFigure;
use App\Data\Ledger\LedgerPeriod;
use App\Enums\Governance\AuditEvent;
use App\Exports\Ledger\AccountStatementExport;
use App\Models\LedgerAccount;
use App\Models\User;
use App\Support\Ledger\LedgerLines;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Prepares an account statement for Excel download (Arabic, right to left) and logs the export
 * (B-8.2 «التصدير يُسجّل»). The page action streams it with `Excel::download()`.
 */
class ExportAccountStatement
{
    use AsAction;

    public function handle(User $actor, LedgerAccount $account, LedgerPeriod $period): AccountStatementExport
    {
        Gate::forUser($actor)->authorize('export', $account);

        $account->loadMissing('book');
        $opening = $period->from === null
            ? ['debit' => 0, 'credit' => 0]
            : LedgerLines::totals(new LedgerFigure($account->book, [$account->code], new LedgerPeriod(null, $period->from)));

        RecordAuditEntry::run(new AuditRecord(
            event: AuditEvent::LedgerExported,
            actor: $actor,
            organization: $actor->organization,
            subject: $account,
            after: [
                'report' => 'account_statement',
                'from' => $period->from?->toIso8601String(),
                'until' => $period->until?->toIso8601String(),
            ],
        ));

        return new AccountStatementExport($account, $period, $account->balanceFrom($opening['debit'], $opening['credit']));
    }
}
