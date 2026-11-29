<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Enums\Billing\BillingAlert;
use App\Enums\Identity\Permissions\AdminPermission;
use App\Enums\Identity\UserStatus;
use App\Enums\Organizations\OrganizationType;
use App\Models\User;
use App\Notifications\Billing\BillingNotification;
use Illuminate\Support\Facades\Notification;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Tells Tayser finance (active holders of `admin.finance.manage`) about share work: a reported
 * payment to verify, a payment to match, a store to suspend. Delivered after commit.
 */
class NotifyFinanceTeam
{
    use AsAction;

    /**
     * @param  array<string, int|string|null>  $subject
     */
    public function handle(BillingAlert $alert, array $subject): int
    {
        $team = User::query()
            ->where('organization_type', OrganizationType::Tayser->value)
            ->where('status', UserStatus::Active)
            ->holdingPermission(AdminPermission::FinanceManage)
            ->get();

        Notification::send($team, new BillingNotification($alert, $subject));

        return $team->count();
    }
}
