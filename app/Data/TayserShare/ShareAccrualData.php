<?php

declare(strict_types=1);

namespace App\Data\TayserShare;

use App\Enums\Ledger\SaleType;
use App\Models\Merchant;
use App\Support\Money\Lyd;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * What earns Tayser a share: a transferred installment (its amount) or a delivered cash sale (its
 * customer cash price), with the rate p snapshotted on the order (ADR 0002 §7).
 */
final readonly class ShareAccrualData
{
    public function __construct(
        public Merchant $merchant,
        public Model $source,
        public SaleType $saleType,
        public Lyd $baseAmount,
        public int $rateBps,
        public CarbonImmutable $at,
    ) {}
}
