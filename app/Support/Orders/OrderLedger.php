<?php

declare(strict_types=1);

namespace App\Support\Orders;

use App\Actions\Ledger\PostLedgerEvent;
use App\Actions\Ledger\ReverseJournalEntry;
use App\Data\Ledger\Events\SaleEvent;
use App\Enums\Ledger\LedgerEventType;
use App\Models\JournalEntry;
use App\Models\Order;
use App\Models\User;
use App\Support\Ledger\LedgerPostings;
use Carbon\CarbonImmutable;

/**
 * The order's journal entries (ADR 0006 §2): the sale is posted when the merchant's acceptance
 * becomes final (the customer's total for the accepted lines, against sales awaiting delivery),
 * reversed if the order is closed before delivery, and moved to revenue at delivery. Posting is
 * idempotent per order.
 */
final class OrderLedger
{
    public static function postSale(Order $order): void
    {
        PostLedgerEvent::run(LedgerPostings::sale(self::event($order)));
    }

    public static function postDelivery(Order $order): void
    {
        PostLedgerEvent::run(LedgerPostings::delivery(self::event($order)));
    }

    /**
     * Reverses the sale of an order closed before delivery; nothing to do when none was posted.
     */
    public static function reverseSale(Order $order, ?User $actor): void
    {
        $entry = JournalEntry::query()->whereMorphedTo('source', $order)->where('event_type', LedgerEventType::Sale)->first();

        if ($entry !== null) {
            ReverseJournalEntry::run($entry, "Order {$order->reference} closed before delivery", $actor);
        }
    }

    private static function event(Order $order): SaleEvent
    {
        return new SaleEvent($order->merchant, $order, $order->payment_type->saleType(), $order->total(), CarbonImmutable::now(), $order->customer);
    }
}
