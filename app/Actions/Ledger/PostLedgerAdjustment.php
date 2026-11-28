<?php

declare(strict_types=1);

namespace App\Actions\Ledger;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Data\Ledger\JournalEntryData;
use App\Data\Ledger\LedgerAdjustmentChange;
use App\Enums\Governance\AuditEvent;
use App\Enums\Ledger\LedgerEventType;
use App\Exceptions\Ledger\AccountNotInBook;
use App\Exceptions\Ledger\AdjustmentEntryNotFound;
use App\Models\JournalEntry;
use App\Models\LedgerAdjustment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Posts an approved manual adjustment, inside the approval's transaction: its lines as a manual
 * entry, or the reversal of the entry it names, recorded in the approver's name and audited.
 */
class PostLedgerAdjustment
{
    use AsAction;

    public function handle(LedgerAdjustment $adjustment, LedgerAdjustmentChange $change, User $approver, string $reason): JournalEntry
    {
        $book = $adjustment->book;

        if ($change->reversesEntry !== null) {
            $original = $book->journalEntries()->where('public_id', $change->reversesEntry)->first() ?? throw new AdjustmentEntryNotFound;
            $entry = ReverseJournalEntry::run($original, $change->memo, $approver);
        } else {
            $entry = PostJournalEntry::run(new JournalEntryData(
                book: $book,
                event: LedgerEventType::ManualAdjustment,
                source: $adjustment,
                lines: $change->journalLines() ?? throw new AccountNotInBook,
                memo: $change->memo,
                postedAt: CarbonImmutable::now(),
                postedBy: $approver,
            ));
        }

        RecordAuditEntry::run(new AuditRecord(
            event: AuditEvent::LedgerAdjustmentPosted,
            actor: $approver,
            organization: $book,
            subject: $entry,
            reason: $reason,
            after: ['adjustment' => $adjustment->public_id, 'entry' => $entry->public_id, 'lines' => $change->lines],
        ));

        return $entry;
    }
}
