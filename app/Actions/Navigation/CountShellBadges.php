<?php

declare(strict_types=1);

namespace App\Actions\Navigation;

use App\Enums\Identity\Permissions\AdminPermission;
use App\Enums\Identity\Permissions\BankPermission;
use App\Enums\Identity\Permissions\MerchantPermission;
use App\Enums\Identity\Portal;
use App\Models\ActivationRequest;
use App\Models\ApprovalRequest;
use App\Models\Bank;
use App\Models\Order;
use App\Models\User;
use App\States\Orders\OrderStatus\NewOrder;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The shell's counters, loaded after the page (deferred): unread notifications, the global "تحتاج إجراء" count
 * and the nav pages' count pills. Each count is scoped to the user's organization (and branch) and only
 * computed when the user may open the page it belongs to.
 */
class CountShellBadges
{
    use AsAction;

    /**
     * @return array{notifications: int, needs_action: int, items: array<string, int>}
     */
    public function handle(User $user, Portal $portal): array
    {
        $items = match ($portal) {
            Portal::Merchant => $this->merchant($user),
            Portal::Bank => $this->bank($user),
            Portal::Admin => $this->admin($user),
        };

        return [
            'notifications' => $user->unreadNotifications()->count(),
            'needs_action' => array_sum($items),
            'items' => $items,
        ];
    }

    /**
     * @return array<string, int>
     */
    private function merchant(User $user): array
    {
        if (! $user->hasPermissionTo(MerchantPermission::OrdersView)) {
            return [];
        }

        return ['orders' => Order::query()->visibleTo($user)->whereState('status', NewOrder::class)->count()];
    }

    /**
     * @return array<string, int>
     */
    private function bank(User $user): array
    {
        $bank = $user->organization;

        if (! $bank instanceof Bank || ! $user->hasPermissionTo(BankPermission::ActivationsReview)) {
            return [];
        }

        return ['activations' => ActivationRequest::query()->whereBelongsTo($bank)->open()->count()];
    }

    /**
     * @return array<string, int>
     */
    private function admin(User $user): array
    {
        if (! $user->hasPermissionTo(AdminPermission::ApprovalsView)) {
            return [];
        }

        return ['tasks' => ApprovalRequest::query()->whereMorphedTo('approverOrganization', $user->organization)->pending()->count()];
    }
}
