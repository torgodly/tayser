<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Enums\Catalog\CatalogNotice;
use App\Enums\Identity\Permissions\MerchantPermission;
use App\Enums\Identity\UserStatus;
use App\Models\Merchant;
use App\Notifications\Catalog\CatalogNotification;
use Illuminate\Support\Facades\Notification;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Notifies the active staff of a merchant who manage its products (owner and branch managers)
 * about a catalog event; the notification is sent after the surrounding transaction commits.
 */
class NotifyMerchantProductTeam
{
    use AsAction;

    /**
     * @param  array<string, int|string|null>  $subject
     */
    public function handle(Merchant $merchant, CatalogNotice $notice, array $subject): int
    {
        $team = $merchant->users()
            ->where('status', UserStatus::Active)
            ->holdingPermission(MerchantPermission::ProductsManage)
            ->get();

        Notification::send($team, CatalogNotification::about($notice, $subject));

        return $team->count();
    }
}
