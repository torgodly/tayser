<?php

declare(strict_types=1);

namespace App\Actions\Navigation;

use App\Enums\Identity\Portal;
use App\Models\User;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The shell's counters, loaded after the page (deferred): unread notifications, the global "تحتاج إجراء" count
 * and the nav pages' count pills (one per badge the Figma sidebar draws). Each count is scoped to the user's
 * organization (and branch) and only computed when the user may open the page it belongs to.
 */
class CountShellBadges
{
    use AsAction;

    /**
     * Pills that are not work waiting on the user (pending invitations); left out of "تحتاج إجراء".
     */
    private const array NOT_IN_NEEDS_ACTION = ['settings'];

    /**
     * @return array{notifications: int, needs_action: int, items: array<string, int>|object, late_bank: string|null}
     */
    public function handle(User $user, Portal $portal): array
    {
        $items = match ($portal) {
            Portal::Merchant => CountMerchantBadges::run($user),
            Portal::Bank => CountBankBadges::run($user),
            Portal::Admin => CountAdminBadges::run($user),
        };

        return [
            'notifications' => $user->unreadNotifications()->count(),
            'needs_action' => array_sum(array_diff_key($items, array_flip(self::NOT_IN_NEEDS_ACTION))),
            // An empty map must stay a JSON object (`{}`), never a list.
            'items' => $items === [] ? (object) [] : $items,
            'late_bank' => $portal === Portal::Admin ? NameLateBank::run($user) : null,
        ];
    }
}
