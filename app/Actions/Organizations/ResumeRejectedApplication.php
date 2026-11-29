<?php

declare(strict_types=1);

namespace App\Actions\Organizations;

use App\Data\Organizations\VerifiedApplicant;
use App\Enums\Governance\AuditEvent;
use App\Models\MerchantApplication;
use App\States\Organizations\Draft;
use App\States\Organizations\Rejected;
use App\Support\Organizations\ApplicationAudit;
use App\Support\Organizations\LockedApplication;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * A rejected applicant re-applies (MW-0.6 «طريق للإعادة، وبقية البيانات محفوظة»): the application
 * returns to a draft with every step's data kept, to be corrected and submitted again.
 */
class ResumeRejectedApplication
{
    use AsAction;

    public function handle(VerifiedApplicant $applicant, MerchantApplication $application): MerchantApplication
    {
        Gate::forUser(null)->authorize('edit', [$application, $applicant]);

        return DB::transaction(function () use ($application): MerchantApplication {
            $locked = LockedApplication::in($application, Rejected::class);
            $previous = $locked->rejection_reason?->value;

            $locked->forceFill([
                'rejection_reason' => null, 'rejection_note' => null, 'missing_items' => null, 'submitted_at' => null,
                'review_due_at' => null, 'expires_at' => now()->addDays(MerchantApplication::DRAFT_LIFETIME_DAYS),
            ]);
            $locked->status->transitionTo(Draft::class);
            ApplicationAudit::record(AuditEvent::MerchantApplicationReopened, null, $locked, Rejected::$name, after: ['previous_rejection_reason' => $previous]);

            return $locked;
        });
    }
}
