<?php

declare(strict_types=1);

namespace App\Actions\Fulfilment;

use App\Enums\Fulfilment\FulfilmentNotice;
use App\Enums\Identity\Permissions\MerchantPermission;
use App\Enums\Identity\UserStatus;
use App\Models\Order;
use App\Notifications\Fulfilment\FulfilmentNotification;
use Illuminate\Support\Facades\Notification;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Tells the order's branch team about a delivery: active staff holding the permission (handover
 * by default; driver management for cash differences), store-wide or at the order's branch.
 * Sent after the transaction commits.
 */
class NotifyFulfilmentTeam
{
    use AsAction;

    /**
     * @param  array<string, int|string|null>  $extra
     */
    public function handle(Order $order, FulfilmentNotice $notice, array $extra = [], MerchantPermission $permission = MerchantPermission::FulfilmentHandover): void
    {
        $order->loadMissing(['merchant', 'customer']);

        $team = $order->merchant->users()->where('status', UserStatus::Active)
            ->holdingPermission($permission)
            ->where(fn ($scope) => $scope->whereNull('branch_id')->orWhere('branch_id', $order->branch_id))
            ->get();

        Notification::send($team, FulfilmentNotification::about($notice, $order, $extra));
    }
}
