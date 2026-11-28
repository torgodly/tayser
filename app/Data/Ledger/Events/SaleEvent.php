<?php

declare(strict_types=1);

namespace App\Data\Ledger\Events;

use App\Enums\Ledger\SaleType;
use App\Models\Merchant;
use App\Support\Money\Lyd;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * A sale or its delivery: the order, how it is paid and its customer total.
 */
final readonly class SaleEvent
{
    public function __construct(
        public Merchant $merchant,
        public Model $order,
        public SaleType $type,
        public Lyd $amount,
        public CarbonImmutable $at,
        public ?Model $customer = null,
    ) {}
}
