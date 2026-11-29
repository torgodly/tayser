<?php

declare(strict_types=1);

namespace App\Actions\Organizations;

use App\Models\MerchantApplication;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The review drawer of an application (A-3.1): every step's data, the documents, the bank of the
 * transfer account, who reviewed it and the store it created.
 */
class ShowMerchantApplication
{
    use AsAction;

    public function handle(User $actor, MerchantApplication $application): MerchantApplication
    {
        Gate::forUser($actor)->authorize('view', $application);

        return $application->load(['transferBank', 'reviewedBy', 'merchant', 'media']);
    }
}
