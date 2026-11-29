<?php

declare(strict_types=1);

namespace App\Support\Fulfilment;

use App\Enums\Fulfilment\FulfilmentRefusalReason;
use App\Exceptions\Fulfilment\FulfilmentRefusal;
use App\Models\Branch;
use App\Models\Order;
use App\Models\PickupCode;
use App\Models\User;
use App\Support\Orders\OrderLifecycle;
use Closure;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

/**
 * A pickup code entered at a branch, checked concurrency-safely: the order row is locked first
 * (the Orders lock order), then the code row, so two staff entering codes for one order are
 * serialised and every wrong attempt is counted. A counted attempt is committed before the
 * refusal is thrown.
 */
final class CodeEntry
{
    /**
     * @template TResult
     *
     * @param  Closure(Order, PickupCode): TResult  $onMatch  runs in the transaction with both rows locked
     * @return TResult
     */
    public static function attempt(User $actor, Branch $branch, string $code, ?Order $order, Closure $onMatch): mixed
    {
        if ($order !== null && $order->merchant_id !== $branch->merchant_id) {
            throw (new ModelNotFoundException)->setModel(Order::class);
        }

        PickupCodeCheck::ensureNotThrottled($actor);
        $code = trim($code);
        $pickup = PickupCodeCheck::isWellFormed($code) || $order !== null ? PickupCodeCheck::find($branch, $code, $order) : null;

        if ($pickup === null) {
            throw PickupCodeCheck::unknown($actor);
        }

        [$result, $refusal] = DB::transaction(function () use ($actor, $branch, $code, $pickup, $onMatch): array {
            $locked = OrderLifecycle::lock($pickup->loadMissing('order')->order);
            $lockedCode = PickupCode::query()->lockForUpdate()->findOrFail($pickup->id);

            if ($lockedCode->used_at !== null || ! PickupCodes::isHandoverable($locked)) {
                return [null, new FulfilmentRefusal(FulfilmentRefusalReason::NotHandoverable)];
            }

            $refusal = PickupCodeCheck::check($lockedCode, $locked, $branch, $code, $actor);

            return $refusal === null ? [$onMatch($locked, $lockedCode), null] : [null, $refusal];
        });

        if ($refusal instanceof FulfilmentRefusal) {
            throw $refusal;
        }

        return $result;
    }
}
