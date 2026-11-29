<?php

declare(strict_types=1);

namespace App\Enums\Identity;

use App\Contracts\StaffRole;
use App\Enums\Identity\Permissions\AdminPermission;
use App\Enums\Identity\Permissions\BankPermission;
use App\Enums\Identity\Permissions\MerchantPermission;
use App\Enums\Organizations\OrganizationType;
use App\Support\Navigation\AdminNavigation;
use App\Support\Navigation\BankNavigation;
use App\Support\Navigation\MerchantNavigation;
use App\Support\Navigation\PortalNavigation;
use BackedEnum;

/**
 * The three web portals; each value is the URL prefix and the route-name prefix.
 */
enum Portal: string
{
    case Merchant = 'merchant';
    case Bank = 'bank';
    case Admin = 'admin';

    public function organizationType(): OrganizationType
    {
        return match ($this) {
            self::Merchant => OrganizationType::Merchant,
            self::Bank => OrganizationType::Bank,
            self::Admin => OrganizationType::Tayser,
        };
    }

    /**
     * Minutes of inactivity before a signed-in session ends (ADR 0003 §5).
     */
    public function idleTimeoutMinutes(): int
    {
        return match ($this) {
            self::Merchant => 30,
            self::Bank, self::Admin => 15,
        };
    }

    /**
     * The permission that lets a user invite and suspend the organization's staff.
     */
    public function manageUsersPermission(): BackedEnum
    {
        return match ($this) {
            self::Merchant => MerchantPermission::UsersManage,
            self::Bank => BankPermission::UsersManage,
            self::Admin => AdminPermission::UsersManage,
        };
    }

    /**
     * The portal's sidebar registry (rail groups, tree pages, shortcuts).
     */
    public function navigation(): PortalNavigation
    {
        return match ($this) {
            self::Merchant => new MerchantNavigation,
            self::Bank => new BankNavigation,
            self::Admin => new AdminNavigation,
        };
    }

    public function dashboardPermission(): BackedEnum
    {
        return match ($this) {
            self::Merchant => MerchantPermission::DashboardView,
            self::Bank => BankPermission::DashboardView,
            self::Admin => AdminPermission::DashboardView,
        };
    }

    /**
     * The permission to reveal masked customer fields, or null when the portal never may (merchants).
     */
    public function revealPermission(): ?BackedEnum
    {
        return match ($this) {
            self::Merchant => null,
            self::Bank => BankPermission::CustomersReveal,
            self::Admin => AdminPermission::CustomersReveal,
        };
    }

    /**
     * The roles that administer an organization of this portal: owner, bank manager, general manager.
     *
     * @return list<StaffRole>
     */
    public function administratorRoles(): array
    {
        return array_values(array_filter($this->roles(), fn (StaffRole $role): bool => $role->isAdministrator()));
    }

    /**
     * @return list<StaffRole>
     */
    public function roles(): array
    {
        return match ($this) {
            self::Merchant => MerchantRole::cases(),
            self::Bank => BankRole::cases(),
            self::Admin => TayserRole::cases(),
        };
    }

    /**
     * @return list<BackedEnum>
     */
    public function permissions(): array
    {
        return match ($this) {
            self::Merchant => MerchantPermission::cases(),
            self::Bank => BankPermission::cases(),
            self::Admin => AdminPermission::cases(),
        };
    }

    /**
     * The route name of a page inside this portal, e.g. `merchant.login`.
     */
    public function route(string $name): string
    {
        return "{$this->value}.{$name}";
    }
}
