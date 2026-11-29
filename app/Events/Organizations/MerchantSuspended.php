<?php

declare(strict_types=1);

namespace App\Events\Organizations;

use App\Models\Merchant;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A store was suspended (A-3.2): it takes no new orders and its products disappear from the app,
 * while existing orders complete. Dispatched after commit for the Orders and Notifications domains
 * to stop new orders and tell the store's customers.
 */
final class MerchantSuspended implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public readonly Merchant $merchant, public readonly string $reason) {}
}
