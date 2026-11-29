<?php

declare(strict_types=1);

namespace App\Actions\Organizations;

use App\Actions\Identity\VerifyPhoneCode;
use App\Data\Organizations\VerifiedApplicant;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\OtpPurpose;
use App\Enums\Organizations\ApplicantMessage;
use App\Enums\Organizations\BranchStatus;
use App\Enums\Organizations\MerchantStatus;
use App\Enums\Organizations\OnboardingRefusalReason;
use App\Exceptions\Organizations\OnboardingRefused;
use App\Models\MerchantApplication;
use App\States\Organizations\Activated;
use App\States\Organizations\Approved;
use App\Support\Organizations\ApplicationAudit;
use App\Support\Organizations\LockedApplication;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;
use Propaganistas\LaravelPhone\PhoneNumber;

/**
 * The owner accepts the merchant agreement with an SMS code (MW-0.5: the rate p, monthly transfers
 * from the bank, the monthly share invoice; no signature or upload). The store and its branches
 * become active and can sell from today (MW-0.6 «المتجر مفعّل»).
 */
class AcceptMerchantAgreement
{
    use AsAction;

    public function handle(VerifiedApplicant $applicant, MerchantApplication $application, string $code): MerchantApplication
    {
        Gate::forUser(null)->authorize('edit', [$application, $applicant]);

        if (! $application->status instanceof Approved) {
            throw new OnboardingRefused(OnboardingRefusalReason::WrongStep);
        }

        VerifyPhoneCode::run(new PhoneNumber($application->owner_phone), OtpPurpose::MerchantAgreement, $code);

        return DB::transaction(function () use ($application): MerchantApplication {
            $locked = LockedApplication::in($application, Approved::class);
            $merchant = $locked->merchant()->lockForUpdate()->firstOrFail();

            $merchant->forceFill(['status' => MerchantStatus::Active, 'agreement_accepted_at' => now()])->save();
            $merchant->branches()->where('status', BranchStatus::SettingUp)->update(['status' => BranchStatus::Active]);
            $locked->forceFill(['activated_at' => now()]);
            $locked->status->transitionTo(Activated::class);

            ApplicationAudit::record(AuditEvent::MerchantAgreementAccepted, null, $locked, Approved::$name, after: ['merchant' => $merchant->public_id]);
            NotifyApplicant::run($locked, ApplicantMessage::Activated);

            return $locked;
        });
    }
}
