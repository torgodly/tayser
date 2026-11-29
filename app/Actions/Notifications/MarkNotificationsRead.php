<?php

declare(strict_types=1);

namespace App\Actions\Notifications;

use App\Http\Portals\PortalContext;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * «تحديد الكل كمقروء» on the notifications page (MW-1.3): marks every unread notification of the user as read.
 */
class MarkNotificationsRead
{
    use AsAction;

    public function handle(User $user): int
    {
        return $user->unreadNotifications()->update(['read_at' => now()]);
    }

    public function asController(ActionRequest $request): RedirectResponse
    {
        $this->handle(PortalContext::staff($request));

        return back();
    }
}
