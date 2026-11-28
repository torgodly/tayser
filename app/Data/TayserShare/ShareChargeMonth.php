<?php

declare(strict_types=1);

namespace App\Data\TayserShare;

use App\Support\Money\Lyd;
use Carbon\CarbonImmutable;

/**
 * Tayser's share charged to a merchant for one Tripoli month, as its invoice lines: collected
 * installments and cash sales, each share line rounded once (ADR 0002 §6).
 */
final readonly class ShareChargeMonth
{
    public function __construct(
        public CarbonImmutable $month,
        public Lyd $installmentBase,
        public Lyd $installmentShare,
        public Lyd $cashBase,
        public Lyd $cashShare,
    ) {}

    public function total(): Lyd
    {
        return $this->installmentShare->plus($this->cashShare);
    }

    public static function empty(CarbonImmutable $month): self
    {
        return new self($month, Lyd::zero(), Lyd::zero(), Lyd::zero(), Lyd::zero());
    }
}
