<?php

declare(strict_types=1);

namespace App\Support\LimitIncrease;

use App\Enums\Identity\Permissions\BankPermission;
use App\Enums\Identity\Portal;
use App\Enums\Identity\UserStatus;
use App\Enums\LimitIncrease\LimitIncreaseAlert;
use App\Models\LimitIncreaseRequest;
use App\Models\User;
use App\Notifications\LimitIncrease\LimitIncreaseNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Notification;

/**
 * Who hears about a limit-increase request. On the merchant side: the staff member who asked and
 * the store's owners. On the bank side: the staff who decide limit increases, or only the managers
 * for second approvals and missed deadlines (never the recommender themself). Sent after commit.
 */
final class LimitIncreaseNotifier
{
    public static function merchant(LimitIncreaseRequest $request, LimitIncreaseAlert $alert): void
    {
        $team = $request->merchant->users()
            ->where('status', UserStatus::Active)
            ->where(fn (Builder $query) => $query->whereKey($request->requested_by_id)
                ->orWhere(fn (Builder $owners) => $owners->holdingStaffRole(Portal::Merchant->administratorRoles())))
            ->get();

        Notification::send($team, LimitIncreaseNotification::about($alert, $request));
    }

    public static function bankDeciders(LimitIncreaseRequest $request, LimitIncreaseAlert $alert): void
    {
        self::bank($request, $alert, BankPermission::LimitsDecide, null);
    }

    public static function bankManagers(LimitIncreaseRequest $request, LimitIncreaseAlert $alert, ?User $except = null): void
    {
        self::bank($request, $alert, BankPermission::LimitsDecideAboveOfficer, $except);
    }

    private static function bank(LimitIncreaseRequest $request, LimitIncreaseAlert $alert, BankPermission $permission, ?User $except): void
    {
        $staff = $request->bank->users()
            ->where('status', UserStatus::Active)
            ->holdingPermission($permission)
            ->when($except !== null, fn (Builder $query) => $query->whereKeyNot($except?->id))
            ->get();

        Notification::send($staff, LimitIncreaseNotification::about($alert, $request));
    }
}
