<?php

declare(strict_types=1);

namespace App\Actions\Identity;

use App\Enums\Identity\SecurityEvent;
use App\Enums\Identity\UserStatus;
use App\Models\User;
use App\Notifications\Identity\SecurityEventNotification;
use Illuminate\Support\Facades\Notification;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Notifies the active administrators of the user's organization (owner, bank manager, general
 * manager) about a security event on that user's account.
 */
class NotifyOrganizationAdministrators
{
    use AsAction;

    public function handle(User $user, SecurityEvent $event): int
    {
        $administrators = $user->organization->users()
            ->where('status', UserStatus::Active)
            ->whereKeyNot($user->getKey())
            ->holdingStaffRole($user->portal()->administratorRoles())
            ->get();

        Notification::send($administrators, SecurityEventNotification::about($event, $user));

        return $administrators->count();
    }
}
