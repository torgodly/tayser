<?php

declare(strict_types=1);

namespace App\Data\Ledger;

use App\Enums\Ledger\AgingBucket;
use App\Support\Money\Lyd;
use Illuminate\Database\Eloquent\Model;

/**
 * One counterparty's open balance split by age (null counterparty: lines that name none).
 */
final readonly class AgingRow
{
    /**
     * @param  array<string, Lyd>  $buckets  keyed by AgingBucket value
     */
    public function __construct(
        public ?Model $counterparty,
        public array $buckets,
    ) {}

    public function bucket(AgingBucket $bucket): Lyd
    {
        return $this->buckets[$bucket->value] ?? Lyd::zero();
    }

    public function total(): Lyd
    {
        return Lyd::sum(...array_values($this->buckets));
    }
}
