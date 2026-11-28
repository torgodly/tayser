<?php

declare(strict_types=1);

namespace App\Actions\Ledger;

use App\Data\Ledger\JournalEntryData;
use App\Data\Ledger\JournalLineData;
use App\Exceptions\Ledger\AccountNotInBook;
use App\Exceptions\Ledger\UnbalancedJournalEntry;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\LedgerAccount;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use LogicException;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Posts one balanced, immutable journal entry in a book (ADR 0002 §8). Posting the same event
 * for the same source and key again does nothing and returns the entry already posted; replaying
 * it with a different amount is refused.
 */
class PostJournalEntry
{
    use AsAction;

    public function handle(JournalEntryData $data): JournalEntry
    {
        if (! $data->isBalanced()) {
            throw new UnbalancedJournalEntry;
        }

        foreach ($data->lines as $line) {
            if ($line->account->bookType() !== $data->book->organizationType()) {
                throw new AccountNotInBook;
            }
        }

        $existing = $this->posted($data);

        if ($existing !== null) {
            return $this->sameAs($existing, $data);
        }

        try {
            return DB::transaction(fn (): JournalEntry => $this->write($data, OpenLedgerBook::run($data->book)));
        } catch (UniqueConstraintViolationException $lostRace) {
            return $this->posted($data) ?? throw $lostRace;
        }
    }

    /**
     * @param  list<LedgerAccount>  $accounts
     */
    private function write(JournalEntryData $data, array $accounts): JournalEntry
    {
        $entry = new JournalEntry([
            'event_type' => $data->event,
            'idempotency_key' => $data->idempotencyKey,
            'memo' => $data->memo,
            'posted_at' => $data->postedAt->utc(),
        ]);
        $entry->book()->associate($data->book);
        $entry->source()->associate($data->source);
        $entry->reversalOf()->associate($data->reversalOf);
        $entry->postedBy()->associate($data->postedBy)->save();

        $byCode = collect($accounts)->keyBy(fn (LedgerAccount $account): string => $account->code->value);

        $entry->lines()->saveMany(array_map(function (JournalLineData $line) use ($byCode): JournalLine {
            $account = $byCode->get($line->account->value) ?? throw new AccountNotInBook;
            $model = $account->lines()->make([
                'debit_amount' => $line->debit->dirham(),
                'credit_amount' => $line->credit->dirham(),
                'description' => $line->description,
            ]);

            return $model->counterparty()->associate($line->counterparty);
        }, $data->lines));

        return $entry;
    }

    /**
     * A replay must carry the same amount as the entry already posted under its key; a different
     * amount is a bug in the caller, never a silent no-op.
     */
    private function sameAs(JournalEntry $existing, JournalEntryData $data): JournalEntry
    {
        if ((int) $existing->lines->sum('debit_amount') !== $data->totalDebit()->dirham()) {
            throw new LogicException("A different {$data->event->value} entry was already posted for this source and key.");
        }

        return $existing;
    }

    private function posted(JournalEntryData $data): ?JournalEntry
    {
        return $data->book->journalEntries()
            ->where('event_type', $data->event)
            ->whereMorphedTo('source', $data->source)
            ->where('idempotency_key', $data->idempotencyKey)
            ->with('lines')
            ->first();
    }
}
