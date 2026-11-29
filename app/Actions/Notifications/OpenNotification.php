<?php

declare(strict_types=1);

namespace App\Actions\Notifications;

use App\Http\Portals\PortalContext;
use App\Models\User;
use App\Support\Notifications\NotificationPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Notifications\DatabaseNotification;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Opening a notification (MW-1.3 «كل إشعار يفتح موضعه»): marks it read and goes to its page, or back to the list
 * when it has none. Another user's notification answers 404.
 */
class OpenNotification
{
    use AsAction;

    public function handle(User $user, string $id): DatabaseNotification
    {
        $notification = $user->notifications()->whereKey($id)->firstOrFail();
        $notification->markAsRead();

        return $notification;
    }

    public function asController(ActionRequest $request, string $notification): RedirectResponse
    {
        $portal = PortalContext::of($request)->value;
        $opened = NotificationPresenter::present($this->handle(PortalContext::staff($request), $notification), $portal);

        return redirect($opened['target'] ?? route("{$portal}.notifications.index"));
    }
}
