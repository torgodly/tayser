<?php

declare(strict_types=1);

namespace App\Enums\Identity;

use App\Contracts\StaffRole;
use App\Enums\Identity\Permissions\MerchantPermission as P;
use BackedEnum;

/**
 * Merchant staff roles (docs/spec/merchant-web.md §1.1). Finance stays owner-only (plan §8).
 */
enum MerchantRole: string implements StaffRole
{
    case Owner = 'owner';
    case BranchManager = 'branch_manager';
    case Seller = 'seller';

    public function portal(): Portal
    {
        return Portal::Merchant;
    }

    public function roleName(): string
    {
        return "merchant.{$this->value}";
    }

    /**
     * @return list<BackedEnum>
     */
    public function permissions(): array
    {
        return match ($this) {
            self::Owner => P::cases(),
            self::BranchManager => [
                P::DashboardView, P::SalesCreate, P::OrdersView, P::OrdersRespond, P::OrdersViewFinancials,
                P::FulfilmentHandover, P::ProductsView, P::ProductsManage, P::StockManage, P::DriversManage,
                P::ReplacementsManage, P::LimitRequestsCreate, P::ConversationsUse, P::TicketsManage, P::UsersManage,
                P::BranchesManage,
            ],
            self::Seller => [
                P::DashboardView, P::SalesCreate, P::OrdersView, P::FulfilmentHandover, P::ProductsView,
                P::LimitRequestsCreate, P::ConversationsUse,
            ],
        };
    }

    /**
     * Owners invite branch managers and sellers; branch managers invite sellers (MW-11.2).
     *
     * @return list<StaffRole>
     */
    public function invitableRoles(): array
    {
        return match ($this) {
            self::Owner => [self::BranchManager, self::Seller],
            self::BranchManager => [self::Seller],
            self::Seller => [],
        };
    }

    public function isAdministrator(): bool
    {
        return $this === self::Owner;
    }
}
