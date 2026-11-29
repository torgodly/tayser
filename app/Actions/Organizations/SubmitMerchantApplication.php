<?php

declare(strict_types=1);

namespace App\Actions\Organizations;

use App\Actions\Identity\VerifyPhoneCode;
use App\Data\Organizations\VerifiedApplicant;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\OtpPurpose;
use App\Enums\Identity\Permissions\AdminPermission;
use App\Enums\Organizations\ApplicantMessage;
use App\Enums\Organizations\ApplicationConsent;
use App\Enums\Organizations\OnboardingAlert;
use App\Enums\Organizations\OnboardingRefusalReason;
use App\Exceptions\Organizations\OnboardingRefused;
use App\Models\MerchantApplication;
use App\Notifications\Organizations\OnboardingNotification;
use App\States\Organizations\Draft;
use App\States\Organizations\MissingInfo;
use App\States\Organizations\Submitted;
use App\Support\Organizations\ApplicationAudit;
use App\Support\Organizations\LockedApplication;
use App\Support\Organizations\ReviewDeadline;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;
use Propaganistas\LaravelPhone\PhoneNumber;

/**
 * Step 8.2 (MW-0.4): with every step complete, every consent given and the owner's SMS code, the
 * application goes to Tayser operations, who owe an answer within two business days. After missing
 * items it is submitted the same way once each requested item was provided (GS1-04).
 */
class SubmitMerchantApplication
{
    use AsAction;

    /**
     * @param  list<ApplicationConsent>  $consents
     */
    public function handle(VerifiedApplicant $applicant, MerchantApplication $application, array $consents, string $code): MerchantApplication
    {
        Gate::forUser(null)->authorize('edit', [$application, $applicant]);
        $given = array_values(array_unique(array_map(fn (ApplicationConsent $consent): string => $consent->value, $consents)));

        if (count($given) !== count(ApplicationConsent::cases())) {
            throw new OnboardingRefused(OnboardingRefusalReason::ConsentsRequired);
        }

        if (! $application->status->isEditable() || ! $application->isReadyToSubmit()) {
            throw new OnboardingRefused($application->status->isEditable() ? OnboardingRefusalReason::Incomplete : OnboardingRefusalReason::WrongStep);
        }

        VerifyPhoneCode::run(new PhoneNumber($application->owner_phone), OtpPurpose::MerchantApplicationSubmit, $code);

        return DB::transaction(fn (): MerchantApplication => $this->submit($application, $given));
    }

    /**
     * @param  list<string>  $consents
     */
    private function submit(MerchantApplication $application, array $consents): MerchantApplication
    {
        $locked = LockedApplication::in($application, Draft::class, MissingInfo::class);
        $from = $locked->status->getValue();

        if (! $locked->isReadyToSubmit()) {
            throw new OnboardingRefused(OnboardingRefusalReason::Incomplete);
        }

        $locked->forceFill(['consents' => $consents, 'submitted_at' => now(), 'review_due_at' => ReviewDeadline::after(now()), 'expires_at' => null]);
        $locked->status->transitionTo(Submitted::class);

        ApplicationAudit::record(AuditEvent::MerchantApplicationSubmitted, null, $locked, $from);
        NotifyOrganizationTeam::run(null, AdminPermission::MerchantsOnboard, OnboardingNotification::about(
            $from === MissingInfo::$name ? OnboardingAlert::ApplicationResubmitted : OnboardingAlert::ApplicationSubmitted,
            ['application' => $locked->public_id, 'reference' => $locked->reference(), 'store' => $locked->business['trade_name'] ?? null],
        ));
        NotifyApplicant::run($locked, ApplicantMessage::Submitted, [
            'date' => $locked->review_due_at?->setTimezone(ReviewDeadline::TIMEZONE)->toDateString() ?? '',
        ]);

        return $locked;
    }
}
