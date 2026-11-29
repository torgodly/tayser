<?php

declare(strict_types=1);

namespace App\Actions\Notifications;

use App\Http\Portals\PortalContext;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The bell's panel (MW-1.3 from the shell): the latest notifications and the unread count, as JSON fetched when the
 * panel opens.
 */
class ShowNotificationFeed
{
    use AsAction;

    public const int SIZE = 6;

    /**
     * @return array{items: list<array<string, mixed>>, unread: int}
     */
    public function handle(User $user, string $portal): array
    {
        return [
            'items' => array_values(ListUserNotifications::run($user, $portal, self::SIZE)->items()),
            'unread' => $user->unreadNotifications()->count(),
        ];
    }

    public function asController(ActionRequest $request): JsonResponse
    {
        return response()->json($this->handle(PortalContext::staff($request), PortalContext::of($request)->value));
    }
}
