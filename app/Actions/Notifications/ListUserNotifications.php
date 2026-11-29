<?php

declare(strict_types=1);

namespace App\Actions\Notifications;

use App\Models\User;
use App\Support\Notifications\NotificationPresenter;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Pagination\LengthAwarePaginator;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The signed-in user's in-app notifications (MW-1.3), newest first and allow-listed by the presenter. Only the
 * user's own notifications are ever read.
 */
class ListUserNotifications
{
    use AsAction;

    /**
     * @return LengthAwarePaginator<int, array{id: string, kind: string, params: array<string, int|string>, target: string|null, open_url: string|null, read: bool, created_at: string}>
     */
    public function handle(User $user, string $portal, int $perPage = 20, int $page = 1): LengthAwarePaginator
    {
        return $user->notifications()->reorder()->latest()->orderByDesc('id')
            ->paginate(min(max($perPage, 1), 50), ['*'], 'page', max($page, 1))
            ->through(fn (DatabaseNotification $notification): array => NotificationPresenter::present($notification, $portal));
    }
}
