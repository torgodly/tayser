<?php

declare(strict_types=1);

namespace App\Data\Ledger;

use App\Enums\Ledger\AgingBucket;
use App\Models\LedgerAccount;
use App\Support\Money\Lyd;
use Carbon\CarbonImmutable;

/**
 * Open receivables of one account by counterparty and age (أعمار الديون) as of an instant.
 */
final readonly class ReceivablesAging
{
    /**
     * @param  list<AgingRow>  $rows
     */
    public function __construct(
        public LedgerAccount $account,
        public CarbonImmutable $asOf,
        public array $rows,
    ) {}

    public function bucketTotal(AgingBucket $bucket): Lyd
    {
        return Lyd::sum(...array_map(fn (AgingRow $row): Lyd => $row->bucket($bucket), $this->rows));
    }

    public function total(): Lyd
    {
        return Lyd::sum(...array_map(fn (AgingRow $row): Lyd => $row->total(), $this->rows));
    }
}
