<?php

declare(strict_types=1);

namespace App\Actions\Organizations;

use App\Data\Organizations\BusinessDetails;
use App\Data\Organizations\VerifiedApplicant;
use App\Enums\Organizations\ApplicationStep;
use App\Models\MerchantApplication;
use App\Support\Organizations\ApplicationProgress;
use App\Support\Organizations\LockedApplication;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Step 2 (MW-0.4): saves the business data, prefilled from the register and reviewed by the
 * applicant («مُلئت من السجل التجاري · راجعها»).
 */
class SaveBusinessDetails
{
    use AsAction;

    public function handle(VerifiedApplicant $applicant, MerchantApplication $application, BusinessDetails $details): MerchantApplication
    {
        Gate::forUser(null)->authorize('edit', [$application, $applicant]);
        $details->validate();

        return DB::transaction(function () use ($application, $details): MerchantApplication {
            $locked = LockedApplication::editable($application);
            $locked->forceFill(['business' => $details->toArray()]);

            return ApplicationProgress::save($locked, ApplicationStep::Business);
        });
    }
}
