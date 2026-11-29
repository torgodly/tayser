<?php

declare(strict_types=1);

namespace App\Actions\TayserShare;

use App\Actions\Ledger\ReverseJournalEntry;
use App\Enums\Ledger\LedgerEventType;
use App\Models\ShareAccrual;
use App\Models\ShareAccrualReversal;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Takes back a share that should never have been earned (a transfer the bank returned, a delivery
 * cancelled after the fact): both books' accrual entries are reversed (rules.md R8.6) and the
 * accrual is marked reversed, so statements and invoices no longer bill it. Called by the transfer
 * and delivery domains; idempotent, a second call returns the existing reversal.
 */
class ReverseShareAccrual
{
    use AsAction;

    public function handle(ShareAccrual $accrual, string $reason, ?User $actor = null, ?CarbonImmutable $at = null): ShareAccrualReversal
    {
        return DB::transaction(function () use ($accrual, $reason, $actor, $at): ShareAccrualReversal {
            $locked = ShareAccrual::query()->lockForUpdate()->findOrFail($accrual->id);
            $existing = $locked->reversal()->first();

            if ($existing !== null) {
                return $existing;
            }

            $locked->journalEntries()->where('event_type', LedgerEventType::ShareAccrued)->orderBy('id')->get()
                ->each(fn ($entry) => ReverseJournalEntry::run($entry, $reason, $actor, $at));

            $reversal = new ShareAccrualReversal(['reason' => $reason, 'reversed_at' => ($at ?? CarbonImmutable::now())->utc()]);
            $reversal->accrual()->associate($locked);
            $reversal->reversedBy()->associate($actor)->save();

            return $reversal;
        });
    }
}
