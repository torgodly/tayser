<?php

declare(strict_types=1);

namespace App\Actions\Replacements;

use App\Enums\Identity\Permissions\MerchantPermission;
use App\Enums\Identity\UserStatus;
use App\Enums\Replacements\ReplacementNotice;
use App\Models\ReplacementRequest;
use App\Notifications\Replacements\ReplacementNotification;
use Illuminate\Support\Facades\Notification;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Tells the staff who answer replacement requests at the request's branch (owners, and that branch's manager) about
 * it, in the bell (MW-1.3). Queued after the transaction commits.
 */
class NotifyReplacementTeam
{
    use AsAction;

    public function handle(ReplacementRequest $request, ReplacementNotice $notice): void
    {
        $request->loadMissing(['merchant', 'customer']);

        $team = $request->merchant->users()->where('status', UserStatus::Active)
            ->holdingPermission(MerchantPermission::ReplacementsManage)
            ->where(fn ($scope) => $scope->whereNull('branch_id')->orWhere('branch_id', $request->branch_id))
            ->get();

        Notification::send($team, ReplacementNotification::about($notice, $request));
    }
}
