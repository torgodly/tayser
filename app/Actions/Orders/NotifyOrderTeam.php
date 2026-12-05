<?php

declare(strict_types=1);

namespace App\Actions\Orders;

use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\Permissions\MerchantPermission;
use App\Enums\Identity\UserStatus;
use App\Enums\Orders\OrderNotice;
use App\Models\Order;
use App\Notifications\Orders\OrderNotification;
use App\Settings\OperationsSettings;
use Illuminate\Support\Facades\Notification;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Tells the merchant staff who answer orders at the order's branch (owners and managers of all
 * branches, and that branch's manager, plus its sellers while the operations setting
 * `sellers_respond_to_orders` is on) about the order. Sent after the transaction commits.
 */
class NotifyOrderTeam
{
    use AsAction;

    public function __construct(private readonly OperationsSettings $settings) {}

    public function handle(Order $order, OrderNotice $notice): void
    {
        $order->loadMissing(['merchant', 'customer']);

        $team = $order->merchant->users()->where('status', UserStatus::Active)
            ->where(fn ($answers) => $answers->holdingPermission(MerchantPermission::OrdersRespond)
                ->when($this->settings->sellers_respond_to_orders, fn ($sellers) => $sellers->orWhere(fn ($seller) => $seller->holdingStaffRole([MerchantRole::Seller]))))
            ->where(fn ($scope) => $scope->whereNull('branch_id')->orWhere('branch_id', $order->branch_id))
            ->get();

        Notification::send($team, OrderNotification::about($notice, $order));
    }
}
