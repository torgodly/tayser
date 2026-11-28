<?php

declare(strict_types=1);

namespace App\Data\Ledger\Events;

use App\Models\Bank;
use App\Models\Merchant;
use App\Support\Money\Lyd;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * The bank's monthly transfer of deducted installments to a merchant.
 */
final readonly class MerchantTransferEvent
{
    public function __construct(
        public Bank $bank,
        public Merchant $merchant,
        public Model $transfer,
        public Lyd $amount,
        public CarbonImmutable $at,
    ) {}
}
