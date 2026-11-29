<?php

declare(strict_types=1);

namespace App\Support\Deductions;

use App\Enums\Deductions\CollectionAlert;
use App\Enums\Identity\Permissions\AdminPermission;
use App\Enums\Identity\Permissions\BankPermission;
use App\Enums\Identity\Permissions\MerchantPermission;
use App\Enums\Identity\UserStatus;
use App\Models\Bank;
use App\Models\Merchant;
use App\Models\TayserOrganization;
use App\Models\User;
use App\Notifications\Deductions\CollectionNotification;
use BackedEnum;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\Notification;

/**
 * Who hears about collection: the store's finance staff (installments and transfers, MW6), the
 * bank's collection staff (B-5), and the Tayser team holding the permission the alert concerns.
 * Sent after commit.
 */
final class CollectionNotifier
{
    /**
     * @param  array<string, string|int|null>  $details
     */
    public static function merchant(Merchant $merchant, CollectionAlert $alert, array $details): void
    {
        self::send($merchant->users(), MerchantPermission::InstallmentsView, $alert, $details);
    }

    /**
     * @param  array<string, string|int|null>  $details
     */
    public static function bank(Bank $bank, CollectionAlert $alert, array $details): void
    {
        self::send($bank->users(), BankPermission::DeductionsManage, $alert, $details);
    }

    /**
     * @param  array<string, string|int|null>  $details
     */
    public static function tayser(CollectionAlert $alert, array $details, AdminPermission ...$permissions): void
    {
        $tayser = TayserOrganization::current();
        $staff = collect($permissions)
            ->flatMap(fn (AdminPermission $permission): Collection => self::holding($tayser->users(), $permission))
            ->unique('id')->values();

        Notification::send($staff, new CollectionNotification($alert, $details));
    }

    /**
     * @param  MorphMany<User, *>  $users
     * @param  array<string, string|int|null>  $details
     */
    private static function send(MorphMany $users, BackedEnum $permission, CollectionAlert $alert, array $details): void
    {
        Notification::send(self::holding($users, $permission), new CollectionNotification($alert, $details));
    }

    /**
     * @param  MorphMany<User, *>  $users
     * @return Collection<int, User>
     */
    private static function holding(MorphMany $users, BackedEnum $permission): Collection
    {
        return $users->where('status', UserStatus::Active)->holdingPermission($permission)->get();
    }
}
