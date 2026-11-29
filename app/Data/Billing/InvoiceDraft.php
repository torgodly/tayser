<?php

declare(strict_types=1);

namespace App\Data\Billing;

use App\Support\Money\Lyd;

/**
 * What an invoice would bill now: the accruals not billed yet, the base and full-precision share of
 * each line, and the shares rounded once per line (ADR 0002 §6). `rateBps` is set when every
 * accrual carries the same rate p.
 */
final readonly class InvoiceDraft
{
    /**
     * @param  list<int>  $accrualIds
     */
    public function __construct(
        public array $accrualIds,
        public Lyd $installmentBase,
        public Lyd $installmentAccrued,
        public Lyd $cashBase,
        public Lyd $cashAccrued,
        public ?int $rateBps,
    ) {}

    public function isEmpty(): bool
    {
        return $this->accrualIds === [];
    }

    public function installmentShare(): Lyd
    {
        return $this->installmentAccrued->roundedToLine();
    }

    public function cashShare(): Lyd
    {
        return $this->cashAccrued->roundedToLine();
    }

    public function accruedTotal(): Lyd
    {
        return $this->installmentAccrued->plus($this->cashAccrued);
    }

    public function total(): Lyd
    {
        return $this->installmentShare()->plus($this->cashShare());
    }

    /**
     * The invoice columns these figures fill.
     *
     * @return array<string, int|null>
     */
    public function toAttributes(): array
    {
        return [
            'rate_bps' => $this->rateBps,
            'installment_base_amount' => $this->installmentBase->dirham(),
            'installment_share_amount' => $this->installmentShare()->dirham(),
            'cash_base_amount' => $this->cashBase->dirham(),
            'cash_share_amount' => $this->cashShare()->dirham(),
            'accrued_amount' => $this->accruedTotal()->dirham(),
            'total_amount' => $this->total()->dirham(),
        ];
    }
}
