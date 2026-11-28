<?php

declare(strict_types=1);

namespace App\Actions\Ledger;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Data\Ledger\JournalEntryData;
use App\Data\Ledger\JournalLineData;
use App\Enums\Governance\AuditEvent;
use App\Enums\Ledger\LedgerEventType;
use App\Exceptions\Ledger\ReversalCannotBeReversed;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\User;
use App\Support\Money\Lyd;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Corrects a posted entry the only way the ledger allows: a mirror entry in the same book that
 * swaps every debit and credit and names the original in `reversal_of` (rules.md R8.6). An entry
 * is reversed at most once; asking again returns the existing reversal.
 */
class ReverseJournalEntry
{
    use AsAction;

    public function handle(JournalEntry $entry, string $memo, ?User $actor = null, ?CarbonImmutable $at = null): JournalEntry
    {
        if ($entry->reversal_of_id !== null) {
            throw new ReversalCannotBeReversed;
        }

        $entry->loadMissing(['book', 'lines.account', 'lines.counterparty']);

        return DB::transaction(function () use ($entry, $memo, $actor, $at): JournalEntry {
            $reversal = PostJournalEntry::run(new JournalEntryData(
                book: $entry->book,
                event: LedgerEventType::Reversal,
                source: $entry,
                lines: array_values($entry->lines->map(fn (JournalLine $line): JournalLineData => new JournalLineData(
                    account: $line->account->code,
                    debit: Lyd::ofDirham($line->credit_amount),
                    credit: Lyd::ofDirham($line->debit_amount),
                    counterparty: $line->counterparty,
                    description: $line->description,
                ))->all()),
                memo: $memo,
                postedAt: $at ?? CarbonImmutable::now(),
                postedBy: $actor,
                reversalOf: $entry,
            ));

            if ($actor !== null && $reversal->wasRecentlyCreated) {
                $this->audit($entry, $reversal, $actor, $memo);
            }

            return $reversal;
        });
    }

    private function audit(JournalEntry $entry, JournalEntry $reversal, User $actor, string $memo): void
    {
        RecordAuditEntry::run(new AuditRecord(
            event: AuditEvent::JournalEntryReversed,
            actor: $actor,
            organization: $entry->book,
            subject: $reversal,
            reason: $memo,
            before: ['entry' => $entry->public_id],
            after: ['reversal' => $reversal->public_id],
        ));
    }
}
