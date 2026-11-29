<?php

declare(strict_types=1);

namespace App\Actions\Organizations;

use App\Enums\Governance\AuditEvent;
use App\Enums\Organizations\ApplicantMessage;
use App\Enums\Organizations\ApplicationRejectionReason;
use App\Enums\Organizations\OnboardingRefusalReason;
use App\Exceptions\Organizations\OnboardingRefused;
use App\Models\MerchantApplication;
use App\Models\User;
use App\States\Organizations\MissingInfo;
use App\States\Organizations\Rejected;
use App\States\Organizations\Submitted;
use App\Support\Organizations\ApplicationAudit;
use App\Support\Organizations\LockedApplication;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Tayser operations reject an application with a written reason (A-3.1, GS1-05); "other" needs a
 * note. The applicant is told why and can correct the data and re-apply.
 */
class RejectMerchantApplication
{
    use AsAction;

    public const int MIN_NOTE_LENGTH = 5;

    public function handle(User $actor, MerchantApplication $application, ApplicationRejectionReason $reason, ?string $note = null): MerchantApplication
    {
        Gate::forUser($actor)->authorize('review', $application);
        $note = $note === null || trim($note) === '' ? null : trim($note);

        if ($reason->requiresNote() && mb_strlen((string) $note) < self::MIN_NOTE_LENGTH) {
            throw new OnboardingRefused(OnboardingRefusalReason::NoteRequired);
        }

        return DB::transaction(function () use ($actor, $application, $reason, $note): MerchantApplication {
            $locked = LockedApplication::in($application, Submitted::class, MissingInfo::class);
            $from = $locked->status->getValue();
            $locked->forceFill(['rejection_reason' => $reason, 'rejection_note' => $note, 'reviewed_at' => now()])->reviewedBy()->associate($actor);
            $locked->status->transitionTo(Rejected::class);

            ApplicationAudit::record(AuditEvent::MerchantApplicationRejected, $actor, $locked, $from, $note, ['rejection_reason' => $reason->value]);
            NotifyApplicant::run($locked, ApplicantMessage::Rejected, ['reason' => $note ?? $reason->label($locked->locale)]);

            return $locked;
        });
    }
}
