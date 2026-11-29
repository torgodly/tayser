<?php

declare(strict_types=1);

namespace App\Actions\Organizations;

use App\Data\Organizations\CommercialRegisterDetails;
use App\Data\Organizations\VerifiedApplicant;
use App\Enums\Organizations\ApplicationStep;
use App\Enums\Organizations\OnboardingRefusalReason;
use App\Exceptions\Organizations\OnboardingRefused;
use App\Models\Merchant;
use App\Models\MerchantApplication;
use App\States\Organizations\Approved;
use App\States\Organizations\MissingInfo;
use App\States\Organizations\Submitted;
use App\Support\Organizations\ApplicationProgress;
use App\Support\Organizations\LockedApplication;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Step 1 (MW-0.4): saves the commercial register as the applicant confirmed it. A register already
 * linked to a store, or to another application under review, is refused: no duplicate stores
 * («السجل مسجّل مسبقاً»).
 */
class SaveCommercialRegister
{
    use AsAction;

    public function handle(VerifiedApplicant $applicant, MerchantApplication $application, CommercialRegisterDetails $details): MerchantApplication
    {
        Gate::forUser(null)->authorize('edit', [$application, $applicant]);
        $details->validate();
        $register = $details->toArray();

        return DB::transaction(function () use ($application, $register): MerchantApplication {
            $locked = LockedApplication::editable($application);
            $this->ensureNotRegistered($locked, $register['cr_number']);
            $locked->forceFill(['cr_number' => $register['cr_number'], 'owner_name' => $register['owner_name'], 'commercial_register' => $register]);

            return ApplicationProgress::save($locked, ApplicationStep::CommercialRegister);
        });
    }

    private function ensureNotRegistered(MerchantApplication $application, string $crNumber): void
    {
        $taken = Merchant::query()->where('cr_number', $crNumber)->exists()
            || MerchantApplication::query()->whereKeyNot($application->id)->where('cr_number', $crNumber)
                ->whereIn('status', [Submitted::$name, MissingInfo::$name, Approved::$name])->exists();

        if ($taken) {
            throw new OnboardingRefused(OnboardingRefusalReason::CrAlreadyRegistered);
        }
    }
}
