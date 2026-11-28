<?php

declare(strict_types=1);

namespace App\Enums\Identity;

use App\Contracts\StaffRole;
use App\Enums\Identity\Permissions\AdminPermission as P;
use BackedEnum;

/**
 * Tayser team roles (docs/spec/admin-web.md §1.1). The general manager is the second approver.
 */
enum TayserRole: string implements StaffRole
{
    case GeneralManager = 'general_manager';
    case Operations = 'operations';
    case Finance = 'finance';
    case RiskCompliance = 'risk_compliance';
    case Support = 'support';
    case Content = 'content';

    public function portal(): Portal
    {
        return Portal::Admin;
    }

    public function roleName(): string
    {
        return "tayser.{$this->value}";
    }

    /**
     * @return list<BackedEnum>
     */
    public function permissions(): array
    {
        return match ($this) {
            self::GeneralManager => P::cases(),
            self::Operations => [
                P::DashboardView, P::CustomersView, P::CustomersReveal, P::CustomersFlagLiftPropose, P::MerchantsView,
                P::MerchantsOnboard, P::MerchantsVerifyOwnership, P::MerchantsRatePropose,
                P::MerchantsSuspensionPropose, P::BanksView, P::BanksManualModePropose, P::OrdersView,
                P::ArbitrationDecide, P::CashSwitchPropose, P::ApprovalsView, P::CatalogModerate,
            ],
            self::Finance => [
                P::DashboardView, P::MerchantsView, P::FinanceManage, P::LedgerExport, P::LedgerAdjust, P::DunningPropose,
                P::PoliciesPropose, P::ReportsView, P::ApprovalsView,
            ],
            self::RiskCompliance => [
                P::DashboardView, P::CustomersView, P::CustomersReveal, P::CustomersFlagLiftApprove, P::CustomersFreeze,
                P::FraudDecisionApprove, P::RiskManage, P::AuditView, P::PoliciesPropose, P::ApprovalsView,
            ],
            self::Support => [
                P::DashboardView, P::CustomersView, P::CustomersReveal, P::TicketsManage, P::ArbitrationDecide,
            ],
            self::Content => [P::DashboardView, P::CatalogManage, P::CatalogModerate, P::BannersManage],
        };
    }

    /**
     * The general manager builds the team (admin-web.md §1.1); a second general manager is never
     * invited, so nobody can create their own checker.
     *
     * @return list<StaffRole>
     */
    public function invitableRoles(): array
    {
        return match ($this) {
            self::GeneralManager => [self::Operations, self::Finance, self::RiskCompliance, self::Support, self::Content],
            self::Operations, self::Finance, self::RiskCompliance, self::Support, self::Content => [],
        };
    }

    public function isAdministrator(): bool
    {
        return $this === self::GeneralManager;
    }
}
