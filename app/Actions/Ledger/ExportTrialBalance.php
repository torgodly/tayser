<?php

declare(strict_types=1);

namespace App\Actions\Ledger;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Enums\Governance\AuditEvent;
use App\Exports\Ledger\TrialBalanceExport;
use App\Models\Bank;
use App\Models\LedgerAccount;
use App\Models\Merchant;
use App\Models\TayserOrganization;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Prepares the actor's book's trial balance for Excel download and logs the export.
 */
class ExportTrialBalance
{
    use AsAction;

    public function handle(User $actor, Merchant|Bank|TayserOrganization $book, ?CarbonImmutable $asOf = null): TrialBalanceExport
    {
        Gate::forUser($actor)->authorize('exportBook', [LedgerAccount::class, $book]);

        $trialBalance = BuildTrialBalance::run($actor, $book, $asOf);

        RecordAuditEntry::run(new AuditRecord(
            event: AuditEvent::LedgerExported,
            actor: $actor,
            organization: $actor->organization,
            subject: $book,
            after: ['report' => 'trial_balance', 'as_of' => $trialBalance->asOf->toIso8601String()],
        ));

        return new TrialBalanceExport($trialBalance);
    }
}
