<?php

declare(strict_types=1);

namespace App\Actions\Organizations;

use App\Enums\Governance\AuditEvent;
use App\Enums\Organizations\ApplicantMessage;
use App\Models\MerchantApplication;
use App\Models\User;
use App\States\Organizations\Approved;
use App\States\Organizations\Submitted;
use App\Support\Organizations\ApplicationAudit;
use App\Support\Organizations\LockedApplication;
use App\Support\Organizations\RatePercent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Tayser operations accept an application and send the agreement (A-3.1 «قبول وإرسال الاتفاقية»),
 * setting the store's rate p. The store is created pending activation with its branches, its owner
 * is invited, and its transfer account starts Tayser's and the bank's verification (GS1-02, GS1-03).
 * The owner then accepts the agreement by code.
 */
class ApproveMerchantApplication
{
    use AsAction;

    public function handle(User $actor, MerchantApplication $application, int $rateBps): MerchantApplication
    {
        Gate::forUser($actor)->authorize('review', $application);

        if ($rateBps < 1 || $rateBps > 10_000) {
            throw new InvalidArgumentException('The rate is between 0.01% and 100%.');
        }

        return DB::transaction(function () use ($actor, $application, $rateBps): MerchantApplication {
            $locked = LockedApplication::in($application, Submitted::class);
            $merchant = CreateMerchantFromApplication::run($locked, $rateBps, $actor);

            $locked->forceFill(['rate_bps' => $rateBps, 'reviewed_at' => now()])->reviewedBy()->associate($actor);
            $locked->merchant()->associate($merchant);
            $locked->status->transitionTo(Approved::class);

            ApplicationAudit::record(AuditEvent::MerchantApplicationApproved, $actor, $locked, Submitted::$name, after: [
                'merchant' => $merchant->public_id,
                'rate_bps' => $rateBps,
            ]);
            NotifyApplicant::run($locked, ApplicantMessage::Approved, ['rate' => RatePercent::format($rateBps)]);

            return $locked;
        });
    }
}
