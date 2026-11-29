<?php

declare(strict_types=1);

namespace App\Support\Fulfilment;

use App\Exceptions\Fulfilment\FulfilmentRefusal;
use App\Models\Branch;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\JsonResponse;

/**
 * The global «سلّم برمز الاستلام» window (MW-1.4) over HTTP: the branch a code is entered at, and refusals as JSON
 * the window turns into its states (wrong code with attempts left, locked with minutes, another branch's order),
 * answered 409 so the client tells them from input validation (422).
 */
final class HandoverDesk
{
    /**
     * Branch-bound staff hand over at their branch. The owner works across branches, so the code is checked at the
     * branch of the order it belongs to (an unknown code is still counted against them).
     */
    public static function branchFor(User $actor, Merchant $merchant, string $code): Branch
    {
        $actor->loadMissing('branch');

        if ($actor->branch !== null) {
            return $actor->branch;
        }

        $any = $merchant->branches()->orderBy('id')->firstOrFail();
        $pickup = PickupCodeCheck::isWellFormed(trim($code)) ? PickupCodeCheck::find($any, trim($code), null) : null;

        return $pickup?->loadMissing('order.branch')->order->branch ?? $any;
    }

    /**
     * «أول تحويل 22 ديسمبر 2026» on «تم التسليم» (MW-1.4 4132:43253): the first installment's month on the bank's
     * transfer day (when the store is first paid), once the delivery has created the plan; null for cash, or before
     * the plan exists.
     */
    public static function firstTransfer(Order $order): ?string
    {
        $plan = $order->installmentPlan()->with('bank')->first();
        $first = $plan?->installments()->orderBy('sequence')->first(['due_month']);

        return $plan === null || $first === null ? null : $first->due_month->copy()->day(min($plan->bank->transfer_day, $first->due_month->daysInMonth))->toDateString();
    }

    public static function refusal(FulfilmentRefusal $refusal): JsonResponse
    {
        return response()->json([
            'reason' => $refusal->reason->value,
            'message' => $refusal->userMessage(),
            'details' => $refusal->details,
        ], 409);
    }
}
