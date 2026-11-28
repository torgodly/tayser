<?php

declare(strict_types=1);

namespace App\Data\Ledger\Events;

use App\Models\Merchant;
use App\Models\TayserOrganization;
use App\Support\Money\Lyd;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * A merchant's payment of Tayser's share, made outside the bank system and recorded by Tayser finance.
 */
final readonly class MerchantPaymentEvent
{
    public function __construct(
        public Merchant $merchant,
        public TayserOrganization $tayser,
        public Model $payment,
        public Lyd $amount,
        public CarbonImmutable $at,
        public bool $paidInCash = false,
    ) {}
}
