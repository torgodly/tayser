<?php

declare(strict_types=1);

namespace App\Actions\Ledger;

use App\Data\Ledger\JournalEntryData;
use App\Models\JournalEntry;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The entry point other domains call with a LedgerPostings result: posts the event's entries in
 * every book it touches, all or none. Re-posting the same event does nothing.
 */
class PostLedgerEvent
{
    use AsAction;

    /**
     * @param  list<JournalEntryData>  $entries
     * @return list<JournalEntry>
     */
    public function handle(array $entries): array
    {
        return DB::transaction(fn (): array => array_map(
            fn (JournalEntryData $entry): JournalEntry => PostJournalEntry::run($entry),
            $entries,
        ));
    }
}
