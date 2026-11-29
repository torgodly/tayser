<?php

declare(strict_types=1);

namespace App\Actions\LimitIncrease;

use App\Data\LimitIncrease\MerchantLimitIncreaseView;
use App\Enums\Identity\Portal;
use App\Models\LimitIncreaseRequest;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * One request in the store's side panel (MW-8.2) with its timeline: the increase asked and granted,
 * reminders, the generic outcome and the earliest date for a new request.
 */
class ShowMerchantLimitIncreaseRequest
{
    use AsAction;

    public function handle(User $viewer, LimitIncreaseRequest $request): MerchantLimitIncreaseView
    {
        Gate::forUser($viewer)->authorize('view', $request);

        if ($viewer->portal() !== Portal::Merchant) {
            throw new AuthorizationException;
        }

        return MerchantLimitIncreaseView::details($request->loadMissing(['customer', 'branch', 'requestedBy', 'source']));
    }
}
