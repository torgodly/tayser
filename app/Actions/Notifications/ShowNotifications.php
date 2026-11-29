<?php

declare(strict_types=1);

namespace App\Actions\Notifications;

use App\Http\Portals\PortalContext;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The notifications page (MW-1.3): the user's notifications grouped by day, 20 a page, with the unread count and
 * «تحديد الكل كمقروء».
 */
class ShowNotifications
{
    use AsAction;

    /**
     * @return array{notifications: array{data: list<array<string, mixed>>, current_page: int, last_page: int, per_page: int, total: int}, unread: int}
     */
    public function handle(User $user, string $portal, int $page = 1): array
    {
        $notifications = ListUserNotifications::run($user, $portal, 20, $page);

        return [
            'notifications' => [
                'data' => array_values($notifications->items()),
                'current_page' => $notifications->currentPage(),
                'last_page' => $notifications->lastPage(),
                'per_page' => $notifications->perPage(),
                'total' => $notifications->total(),
            ],
            'unread' => $user->unreadNotifications()->count(),
        ];
    }

    public function asController(ActionRequest $request): Response
    {
        $portal = PortalContext::of($request)->value;

        return Inertia::render("{$portal}/notifications", $this->handle(PortalContext::staff($request), $portal, max(1, $request->integer('page', 1))));
    }
}
