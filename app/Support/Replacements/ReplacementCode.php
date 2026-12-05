<?php

declare(strict_types=1);

namespace App\Support\Replacements;

use App\Models\PickupCode;
use App\Models\ReplacementRequest;

/**
 * The customer's code for collecting the replacement (MW-5.1 «يُسلَّم برمز الاستلام»), as long as an order's pickup
 * code (`fulfilment.pickup_code_length`). Issued when the replacement is reserved; kept as a keyed hash (salted with the
 * store, like pickup codes) to check and encrypted so the customer app can show it again. Three wrong entries lock it
 * for 15 minutes.
 */
final class ReplacementCode
{
    /**
     * A new code on the request (not saved). Returns the plain code.
     */
    public static function issue(ReplacementRequest $request): string
    {
        $code = str_pad((string) random_int(0, 10 ** PickupCode::length() - 1), PickupCode::length(), '0', STR_PAD_LEFT);
        $request->forceFill([
            'handover_code' => $code,
            'handover_code_hash' => PickupCode::hashFor($request->merchant_id, $code),
            'handover_attempts' => 0,
            'handover_locked_until' => null,
        ]);

        return $code;
    }

    public static function matches(ReplacementRequest $request, string $code): bool
    {
        return $request->handover_code_hash !== null && hash_equals($request->handover_code_hash, PickupCode::hashFor($request->merchant_id, $code));
    }

    public static function attemptsLeft(ReplacementRequest $request): int
    {
        return max(ReplacementRequest::MAX_CODE_ATTEMPTS - $request->handover_attempts, 0);
    }
}
