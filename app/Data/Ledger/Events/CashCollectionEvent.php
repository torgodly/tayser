<?php

declare(strict_types=1);

namespace App\Data\Ledger\Events;

use App\Models\Merchant;
use App\Support\Money\Lyd;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * Cash of a cash order: collected from the customer (by a driver, or at the branch when no driver is
 * given), then handed to the branch, where the received amount may differ from the expected one.
 */
final readonly class CashCollectionEvent
{
    public function __construct(
        public Merchant $merchant,
        public Model $collection,
        public Lyd $expected,
        public Lyd $received,
        public CarbonImmutable $at,
        public ?Model $driver = null,
        public ?Model $customer = null,
    ) {}
}
