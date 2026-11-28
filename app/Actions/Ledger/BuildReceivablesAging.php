<?php

declare(strict_types=1);

namespace App\Actions\Ledger;

use App\Data\Ledger\AgingRow;
use App\Data\Ledger\LedgerFigure;
use App\Data\Ledger\LedgerPeriod;
use App\Data\Ledger\ReceivablesAging;
use App\Enums\Ledger\AgingBucket;
use App\Models\JournalLine;
use App\Models\LedgerAccount;
use App\Models\User;
use App\Support\Ledger\LedgerLines;
use App\Support\Money\Lyd;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Ages an account's open balance per counterparty (0–30, 31–60, 61–90, 90+ days): decreases settle
 * the oldest increases first (FIFO), and what stays open is aged by its posting day in Tripoli.
 * Used for customer receivables, the bank's arrears and Tayser's receivables from merchants.
 */
class BuildReceivablesAging
{
    use AsAction;

    public function handle(User $actor, LedgerAccount $account, ?CarbonImmutable $asOf = null): ReceivablesAging
    {
        Gate::forUser($actor)->authorize('view', $account);

        $asOf ??= CarbonImmutable::now();
        $account->loadMissing('book');
        $figure = new LedgerFigure($account->book, [$account->code], LedgerPeriod::before($asOf));
        $lines = LedgerLines::matching($figure)
            ->addSelect('journal_entries.posted_at as entry_posted_at')
            ->orderBy('journal_entries.posted_at')->orderBy('journal_lines.id')
            ->cursor();

        /** @var array<string, array{probe: JournalLine, open: list<array{at: string, amount: int}>, credit: int}> $parties */
        $parties = [];

        foreach ($lines as $line) {
            $key = ($line->counterparty_type ?? '-').':'.($line->counterparty_id ?? 0);
            $parties[$key] ??= ['probe' => $line, 'open' => [], 'credit' => 0];
            $increase = $account->type->isDebitNormal() ? $line->debit_amount - $line->credit_amount : $line->credit_amount - $line->debit_amount;
            $parties[$key] = $this->apply($parties[$key], (string) $line->getAttribute('entry_posted_at'), $increase);
        }

        (new Collection(array_column($parties, 'probe')))->load('counterparty');

        $rows = [];

        foreach ($parties as $party) {
            if ($party['open'] !== []) {
                $rows[] = new AgingRow($party['probe']->counterparty, $this->buckets($party['open'], $asOf));
            }
        }

        return new ReceivablesAging($account, $asOf, $rows);
    }

    /**
     * @param  array{probe: JournalLine, open: list<array{at: string, amount: int}>, credit: int}  $party
     * @return array{probe: JournalLine, open: list<array{at: string, amount: int}>, credit: int}
     */
    private function apply(array $party, string $postedAt, int $increase): array
    {
        $settle = $increase < 0 ? -$increase : min($increase, $party['credit']);
        $party['credit'] -= $increase > 0 ? $settle : 0;

        if ($increase > $settle) {
            $party['open'][] = ['at' => $postedAt, 'amount' => $increase - $settle];

            return $party;
        }

        while ($increase < 0 && $settle > 0 && $party['open'] !== []) {
            $used = min($settle, $party['open'][0]['amount']);
            $settle -= $used;
            $party['open'][0]['amount'] -= $used;

            if ($party['open'][0]['amount'] === 0) {
                array_shift($party['open']);
            }
        }

        $party['credit'] += $increase < 0 ? $settle : 0;

        return $party;
    }

    /**
     * @param  list<array{at: string, amount: int}>  $open
     * @return array<string, Lyd>
     */
    private function buckets(array $open, CarbonImmutable $asOf): array
    {
        $timezone = LedgerPeriod::businessTimezone();
        $today = $asOf->setTimezone($timezone)->startOfDay();
        $buckets = [];

        foreach ($open as $item) {
            $day = CarbonImmutable::parse($item['at'], 'UTC')->setTimezone($timezone)->startOfDay();
            $bucket = AgingBucket::forAge((int) $day->diffInDays($today))->value;
            $buckets[$bucket] = ($buckets[$bucket] ?? Lyd::zero())->plus(Lyd::ofDirham($item['amount']));
        }

        return $buckets;
    }
}
