<?php

declare(strict_types=1);

namespace App\Actions\Organizations;

use App\Data\Organizations\MissingItem;
use App\Enums\Governance\AuditEvent;
use App\Enums\Organizations\ApplicantMessage;
use App\Enums\Organizations\ApplicationDocumentType;
use App\Enums\Organizations\OnboardingRefusalReason;
use App\Exceptions\Organizations\OnboardingRefused;
use App\Models\MerchantApplication;
use App\Models\User;
use App\States\Organizations\MissingInfo;
use App\States\Organizations\Submitted;
use App\Support\Organizations\ApplicationAudit;
use App\Support\Organizations\LockedApplication;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Tayser operations send the application back for named items (A-3.1 «طلب نواقص», GS1-04): the
 * applicant sees exactly what is missing, the review pauses until they provide it and submit again,
 * and the application resumes where it stopped.
 */
class RequestApplicationMissingItems
{
    use AsAction;

    /**
     * @param  list<MissingItem>  $items
     */
    public function handle(User $actor, MerchantApplication $application, array $items): MerchantApplication
    {
        Gate::forUser($actor)->authorize('review', $application);
        $requested = collect($items)->map(fn (MissingItem $item): array => [...$item->toArray(), 'provided_at' => null])
            ->unique('document')->values()->all();

        if ($requested === []) {
            throw new OnboardingRefused(OnboardingRefusalReason::MissingItemsRequired);
        }

        return DB::transaction(function () use ($actor, $application, $requested): MerchantApplication {
            $locked = LockedApplication::in($application, Submitted::class);
            $locked->forceFill(['missing_items' => $requested, 'reviewed_at' => now()])->reviewedBy()->associate($actor);
            $locked->status->transitionTo(MissingInfo::class);

            ApplicationAudit::record(AuditEvent::MerchantApplicationMissingInfo, $actor, $locked, Submitted::$name, after: ['missing_items' => array_column($requested, 'document')]);
            NotifyApplicant::run($locked, ApplicantMessage::MissingInfo, [
                'items' => implode('، ', array_map(fn (array $item): string => ApplicationDocumentType::from($item['document'])->label($locked->locale), $requested)),
            ]);

            return $locked;
        });
    }
}
