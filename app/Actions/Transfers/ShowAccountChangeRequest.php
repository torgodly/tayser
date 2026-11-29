<?php

declare(strict_types=1);

namespace App\Actions\Transfers;

use App\Models\AccountChangeRequest;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The account-change drawer (A-3.3, B-6.2): the current and new accounts (masked), the store and its
 * commercial register, the owner's code time and Tayser's check.
 */
class ShowAccountChangeRequest
{
    use AsAction;

    public function handle(User $actor, AccountChangeRequest $request): AccountChangeRequest
    {
        Gate::forUser($actor)->authorize('view', $request);

        return $request->load(['merchant', 'account.bank', 'account.tayserVerifiedBy', 'previousAccount.bank', 'bank', 'requestedBy', 'rejectedBy']);
    }
}
