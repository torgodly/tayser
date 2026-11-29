<?php

declare(strict_types=1);

namespace App\Support\Transfers;

use App\Enums\Transfers\TransferRefusalReason;
use App\Exceptions\Transfers\TransferRefused;
use App\Models\AccountChangeRequest;
use App\States\Transfers\AccountChangeStatus;

/**
 * Re-reads an account change under a row lock inside the caller's transaction and checks it is still
 * at the expected step, so Tayser and the bank can never decide the same step twice.
 */
final class LockedAccountChange
{
    /**
     * @param  class-string<AccountChangeStatus>  ...$states
     */
    public static function in(AccountChangeRequest $request, string ...$states): AccountChangeRequest
    {
        $locked = AccountChangeRequest::query()->with(['merchant', 'account', 'bank'])->lockForUpdate()->findOrFail($request->id);

        foreach ($states as $state) {
            if ($locked->status instanceof $state) {
                return $locked;
            }
        }

        throw new TransferRefused(TransferRefusalReason::WrongStep);
    }
}
