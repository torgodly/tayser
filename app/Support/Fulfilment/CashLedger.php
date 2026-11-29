<?php

declare(strict_types=1);

namespace App\Support\Fulfilment;

use App\Actions\Ledger\PostLedgerEvent;
use App\Data\Ledger\Events\CashCollectionEvent;
use App\Models\CashCollection;
use App\Support\Ledger\LedgerPostings;
use App\Support\Money\Lyd;
use Carbon\CarbonImmutable;

/**
 * The cash entries of a cash order in the merchant's book (ADR 0006 Ledger §2): the customer
 * pays the driver (cash with drivers, the driver as counterparty) or the branch (cash on hand);
 * the driver then hands it to the branch, any difference landing on driver cash differences.
 * Idempotent per collection through PostLedgerEvent.
 */
final class CashLedger
{
    public static function collected(CashCollection $collection): void
    {
        PostLedgerEvent::run(LedgerPostings::cashCollected(self::event($collection, $collection->expected())));
    }

    public static function handedToBranch(CashCollection $collection): void
    {
        PostLedgerEvent::run(LedgerPostings::cashHandedToBranch(self::event($collection, Lyd::ofDirham((int) $collection->received_amount))));
    }

    private static function event(CashCollection $collection, Lyd $received): CashCollectionEvent
    {
        $collection->loadMissing(['merchant', 'driver', 'order.customer']);

        return new CashCollectionEvent(
            merchant: $collection->merchant,
            collection: $collection,
            expected: $collection->expected(),
            received: $received,
            at: CarbonImmutable::now(),
            driver: $collection->driver,
            customer: $collection->order->customer,
        );
    }
}
