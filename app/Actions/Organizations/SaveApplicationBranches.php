<?php

declare(strict_types=1);

namespace App\Actions\Organizations;

use App\Data\Organizations\BranchDraft;
use App\Data\Organizations\VerifiedApplicant;
use App\Enums\Organizations\ApplicationStep;
use App\Models\MerchantApplication;
use App\Support\Organizations\ApplicationProgress;
use App\Support\Organizations\LockedApplication;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Step 4 (MW-0.4): the store's branches, at least one, each with a distinct name, an address and a
 * city. They become the store's branches on approval.
 */
class SaveApplicationBranches
{
    use AsAction;

    /**
     * @param  list<BranchDraft>  $branches
     */
    public function handle(VerifiedApplicant $applicant, MerchantApplication $application, array $branches): MerchantApplication
    {
        Gate::forUser(null)->authorize('edit', [$application, $applicant]);
        $rows = array_map(fn (BranchDraft $branch): array => $branch->toArray(), $branches);
        Validator::make(['branches' => $rows], BranchDraft::rules())->validate();

        return DB::transaction(function () use ($application, $rows): MerchantApplication {
            $locked = LockedApplication::editable($application);
            $locked->forceFill(['branches' => $rows]);

            return ApplicationProgress::save($locked, ApplicationStep::Branches);
        });
    }
}
