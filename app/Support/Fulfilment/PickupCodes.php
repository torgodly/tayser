<?php

declare(strict_types=1);

namespace App\Support\Fulfilment;

use App\Models\Order;
use App\Models\PickupCode;
use App\States\Orders\OrderStatus\DeliveryFailed;
use App\States\Orders\OrderStatus\Ready;
use App\States\Orders\OrderStatus\WithDriver;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Issues an order's handover code (R7.4, the operations setting `pickup_code_length` digits): random, and unique among the store's unused
 * codes so staff can enter the code alone (MW-1.4). One code per order; refreshing replaces it
 * and keeps a running lock. Each insert runs in a savepoint, so a collision just draws again.
 */
final class PickupCodes
{
    private const int DRAWS = 25;

    /**
     * Ready, out with a driver, or back from a failed delivery: the code may be shown and used.
     */
    public static function isHandoverable(Order $order): bool
    {
        return $order->status instanceof Ready || $order->status instanceof WithDriver || $order->status instanceof DeliveryFailed;
    }

    /**
     * The order's unused code, issued on first use.
     */
    public static function forOrder(Order $order): PickupCode
    {
        $existing = PickupCode::query()->whereBelongsTo($order)->lockForUpdate()->first();

        return $existing ?? self::draw($order, null);
    }

    /**
     * A new code for the order; attempts start again but a running lock stays.
     */
    public static function refresh(Order $order): PickupCode
    {
        $existing = PickupCode::query()->whereBelongsTo($order)->lockForUpdate()->first();

        return self::draw($order, $existing);
    }

    private static function draw(Order $order, ?PickupCode $existing): PickupCode
    {
        $length = PickupCode::length();

        for ($draw = 0; $draw < self::DRAWS; $draw++) {
            $code = str_pad((string) random_int(0, 10 ** $length - 1), $length, '0', STR_PAD_LEFT);

            try {
                return DB::transaction(fn (): PickupCode => self::store($order, $existing, $code));
            } catch (UniqueConstraintViolationException) {
                continue;
            }
        }

        throw new RuntimeException("No free pickup code for merchant {$order->merchant_id}.");
    }

    private static function store(Order $order, ?PickupCode $existing, string $code): PickupCode
    {
        $pickup = $existing ?? new PickupCode;
        $pickup->forceFill([
            'order_id' => $order->id,
            'merchant_id' => $order->merchant_id,
            'code' => $code,
            'code_hash' => PickupCode::hashFor($order->merchant_id, $code),
            'attempts' => 0,
            'issued_at' => now(),
        ])->save();

        return $pickup;
    }
}
