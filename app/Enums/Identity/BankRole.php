<?php

declare(strict_types=1);

namespace App\Enums\Identity;

use App\Contracts\StaffRole;
use App\Enums\Identity\Permissions\BankPermission as P;
use BackedEnum;

/**
 * Bank staff roles (docs/spec/bank-web.md §1.1). Every role may reveal masked data with a reason.
 */
enum BankRole: string implements StaffRole
{
    case Manager = 'manager';
    case ActivationOfficer = 'activation_officer';
    case CollectionOfficer = 'collection_officer';
    case SystemAdmin = 'system_admin';

    public function portal(): Portal
    {
        return Portal::Bank;
    }

    public function roleName(): string
    {
        return "bank.{$this->value}";
    }

    /**
     * @return list<BackedEnum>
     */
    public function permissions(): array
    {
        return match ($this) {
            self::Manager => [
                P::DashboardView, P::ActivationsReopen, P::CustomersView, P::CustomersReveal, P::LimitsDecide,
                P::LimitsDecideAboveOfficer, P::MerchantAccountsConfirm, P::AccountingView,
                P::AccountingApproveAdjustment, P::ReportsView, P::ConversationsUse, P::UsersManage,
                P::PolicyPropose, P::AuditView,
            ],
            self::ActivationOfficer => [
                P::DashboardView, P::ActivationsReview, P::CustomersView, P::CustomersReveal, P::CustomersSuspend,
                P::SalaryUpdatesApprove, P::LimitsDecide, P::RiskManage, P::ConversationsUse,
            ],
            self::CollectionOfficer => [
                P::DashboardView, P::CustomersView, P::CustomersReveal, P::DeductionsManage, P::MonthClose,
                P::TransfersManage, P::MerchantAccountsConfirm, P::AccountingView, P::AccountingAdjust,
                P::ReportsView, P::ConversationsUse,
            ],
            self::SystemAdmin => [
                P::DashboardView, P::CustomersReveal, P::PolicyApprove, P::IntegrationManage, P::UsersManage,
                P::AuditView,
            ],
        };
    }
}
