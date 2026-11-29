<?php

declare(strict_types=1);

namespace App\Actions\Organizations;

use App\Data\Organizations\SalesSettings;
use App\Data\Organizations\VerifiedApplicant;
use App\Enums\Organizations\ApplicationStep;
use App\Models\MerchantApplication;
use App\Support\Organizations\ApplicationProgress;
use App\Support\Organizations\LockedApplication;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Step 7 (MW-0.4): how orders are accepted, the plan lengths offered and how customers receive their
 * goods; branches can change them later.
 */
class SaveSalesSettings
{
    use AsAction;

    public function handle(VerifiedApplicant $applicant, MerchantApplication $application, SalesSettings $settings): MerchantApplication
    {
        Gate::forUser(null)->authorize('edit', [$application, $applicant]);
        $settings->validate();

        return DB::transaction(function () use ($application, $settings): MerchantApplication {
            $locked = LockedApplication::editable($application);
            $locked->forceFill(['sales_settings' => $settings->toArray()]);

            return ApplicationProgress::save($locked, ApplicationStep::SalesSettings);
        });
    }
}
