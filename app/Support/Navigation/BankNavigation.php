<?php

declare(strict_types=1);

namespace App\Support\Navigation;

use App\Enums\Identity\Permissions\BankPermission as Can;

/**
 * Bank portal sidebar (docs/spec/bank-web.md §2): الرئيسية · الزبائن · التحصيل · المحلات, then help and
 * settings. Replace a `placeholder()` with `page()` when its screen is built.
 */
final class BankNavigation implements PortalNavigation
{
    public function groups(): array
    {
        return [
            new NavGroup('home', [
                NavItem::page('dashboard', 'dashboard', Can::DashboardView),
                NavItem::placeholder('tasks', 'tasks', Can::DashboardView),
                NavItem::placeholder('conversations', 'conversations', Can::ConversationsUse),
                NavItem::placeholder('reports', 'reports', Can::ReportsView),
            ]),
            new NavGroup('customers', [
                NavItem::placeholder('activations', 'activations', Can::ActivationsReview),
                NavItem::placeholder('customers', 'customers', Can::CustomersView),
                NavItem::placeholder('limit_requests', 'limit-requests', Can::LimitsDecide),
                NavItem::placeholder('risk', 'risk', Can::RiskManage),
            ]),
            new NavGroup('collection', [
                NavItem::placeholder('deductions', 'deductions', Can::DeductionsManage),
                NavItem::placeholder('deduction_files', 'deduction-files', Can::DeductionsManage),
                NavItem::placeholder('failed_deductions', 'failed-deductions', Can::DeductionsManage),
                NavItem::placeholder('transfers', 'transfers', Can::TransfersManage),
            ]),
            new NavGroup('merchants', [
                NavItem::placeholder('merchants', 'merchants', Can::TransfersManage),
                NavItem::placeholder('account_changes', 'account-changes', Can::MerchantAccountsConfirm),
                NavItem::placeholder('accounting', 'accounting', Can::AccountingView),
            ]),
            new NavGroup('help', [
                NavItem::placeholder('help', 'help', null),
            ], bottom: true),
            new NavGroup('settings', [
                NavItem::placeholder('users', 'settings/users', Can::UsersManage),
                NavItem::placeholder('integration', 'settings/integration', Can::PolicyPropose),
                NavItem::placeholder('audit', 'settings/audit', Can::AuditView),
            ], bottom: true),
        ];
    }

    public function shortcuts(): array
    {
        return [
            new NavShortcut('overdue_activations', 'activations', 'warning', ['status' => 'overdue']),
            new NavShortcut('limit_needs_manager', 'limit_requests', 'danger', ['status' => 'needs_manager']),
        ];
    }
}
