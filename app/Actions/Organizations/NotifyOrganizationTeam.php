<?php

declare(strict_types=1);

namespace App\Actions\Organizations;

use App\Enums\Identity\UserStatus;
use App\Enums\Organizations\OrganizationType;
use App\Models\Bank;
use App\Models\Merchant;
use App\Models\TayserOrganization;
use App\Models\User;
use App\Notifications\Organizations\OnboardingNotification;
use BackedEnum;
use Illuminate\Support\Facades\Notification;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Sends an onboarding notification to the active staff holding a permission: in one organization,
 * or in Tayser when none is given (there is a single Tayser organization). Delivered after commit.
 */
class NotifyOrganizationTeam
{
    use AsAction;

    public function handle(Merchant|Bank|TayserOrganization|null $organization, BackedEnum $permission, OnboardingNotification $notification): int
    {
        $team = User::query()
            ->when(
                $organization === null,
                fn ($query) => $query->where('organization_type', OrganizationType::Tayser->value),
                fn ($query) => $query->whereMorphedTo('organization', $organization),
            )
            ->where('status', UserStatus::Active)
            ->holdingPermission($permission)
            ->get();

        Notification::send($team, $notification);

        return $team->count();
    }
}
