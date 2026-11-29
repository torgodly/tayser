<?php

declare(strict_types=1);

namespace App\Support\Activation;

use App\Enums\Activation\ActivationRefusalReason;
use App\Exceptions\Activation\ActivationRefused;
use App\Models\ActivationRequest;
use App\Models\User;
use App\States\Activation\ActivationStatus;
use Illuminate\Support\Facades\Gate;

/**
 * Re-reads an activation request under a row lock inside the caller's transaction and checks it
 * is still at the expected step, so two decisions on the same request can never both apply.
 */
final class LockedActivation
{
    /**
     * @param  class-string<ActivationStatus>  ...$states
     */
    public static function in(ActivationRequest $request, string ...$states): ActivationRequest
    {
        $locked = ActivationRequest::query()->with(['bank', 'customer'])->lockForUpdate()->findOrFail($request->id);

        foreach ($states as $state) {
            if ($locked->status instanceof $state) {
                return $locked;
            }
        }

        throw new ActivationRefused(ActivationRefusalReason::WrongStep);
    }

    /**
     * Locks the request like `in()`, then authorizes the decision again on the locked row: the
     * check made before the transaction may have read an assignee a manager has since replaced.
     *
     * @param  class-string<ActivationStatus>  ...$states
     */
    public static function decidableBy(User $actor, ActivationRequest $request, string ...$states): ActivationRequest
    {
        $locked = self::in($request, ...$states);
        Gate::forUser($actor)->authorize('decide', $locked);

        return $locked;
    }
}
