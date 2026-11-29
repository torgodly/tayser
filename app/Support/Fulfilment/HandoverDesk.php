<?php

declare(strict_types=1);

namespace App\Support\Fulfilment;

use App\Exceptions\Fulfilment\FulfilmentRefusal;
use App\Models\Branch;
use App\Models\Merchant;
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

    public static function refusal(FulfilmentRefusal $refusal): JsonResponse
    {
        return response()->json([
            'reason' => $refusal->reason->value,
            'message' => $refusal->userMessage(),
            'details' => $refusal->details,
        ], 409);
    }
}
