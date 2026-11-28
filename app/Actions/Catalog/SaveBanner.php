<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Catalog\BannerDetails;
use App\Data\Governance\AuditRecord;
use App\Enums\Catalog\CatalogRefusalReason;
use App\Enums\Governance\AuditEvent;
use App\Exceptions\Catalog\CatalogRefusal;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Merchant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Drafts a new banner or edits one (A-6.1 «بانر جديد»): a short title, a target (an active
 * category, an active store or a product), a placement, a schedule and optional cities.
 * Publishing is PublishBanner.
 */
class SaveBanner
{
    use AsAction;

    public function handle(User $actor, BannerDetails $details, ?Banner $banner = null): Banner
    {
        Gate::forUser($actor)->authorize($banner === null ? 'create' : 'update', $banner ?? Banner::class);

        $this->validate($details);
        $this->assertTargetUsable($details);

        return DB::transaction(function () use ($actor, $details, $banner): Banner {
            $banner ??= new Banner;
            $before = $banner->exists ? $banner->only(['title', 'starts_at', 'ends_at', 'cities']) : [];
            $banner->fill($details->toAttributes());
            $banner->target()->associate($details->target);
            $banner->lastEditedBy()->associate($actor);

            if (! $banner->exists) {
                $banner->createdBy()->associate($actor);
            }

            $banner->save();

            RecordAuditEntry::run(new AuditRecord(
                event: AuditEvent::BannerSaved,
                actor: $actor,
                organization: $actor->organization,
                subject: $banner,
                before: $before,
                after: $banner->only(['title', 'starts_at', 'ends_at', 'cities']),
            ));

            return $banner;
        });
    }

    private function validate(BannerDetails $details): void
    {
        Validator::make([
            'title' => $details->title, 'position' => $details->position, 'cities' => $details->cities,
            'starts_at' => $details->startsAt->toIso8601String(), 'ends_at' => $details->endsAt->toIso8601String(),
        ], [
            'title' => ['required', 'string', 'min:2', 'max:60'],
            'position' => ['integer', 'between:1,20'],
            'cities' => ['nullable', 'array', 'max:20'],
            'cities.*' => ['string', 'max:60'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
        ])->validate();
    }

    private function assertTargetUsable(BannerDetails $details): void
    {
        $target = $details->target;
        $usable = match (true) {
            $target instanceof Category => $target->is_active,
            $target instanceof Merchant => $target->isActive(),
            default => ! $target->isHiddenByTayser(),
        };

        if (! $target->exists || ! $usable) {
            throw new CatalogRefusal(CatalogRefusalReason::BannerTargetInvalid);
        }
    }
}
