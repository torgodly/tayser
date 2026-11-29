<?php

declare(strict_types=1);

namespace App\Support\Navigation;

use App\Enums\Identity\Permissions\AdminPermission as Can;

/**
 * Tayser admin sidebar (docs/spec/admin-web.md §2): الرئيسية · الأطراف · التشغيل · الحوكمة, then help and
 * settings (الحوكمة › الإعدادات links to the same pages). Replace a `placeholder()` with `page()` when its
 * screen is built.
 */
final class AdminNavigation implements PortalNavigation
{
    public function groups(): array
    {
        return [
            new NavGroup('home', [
                NavItem::page('dashboard', 'dashboard', Can::DashboardView),
                NavItem::placeholder('tasks', 'tasks', Can::DashboardView),
                NavItem::placeholder('tickets', 'tickets', Can::TicketsManage),
            ]),
            new NavGroup('parties', [
                NavItem::placeholder('customers', 'customers', Can::CustomersView),
                NavItem::placeholder('merchants', 'merchants', Can::MerchantsView),
                NavItem::placeholder('banks', 'banks', Can::BanksView),
            ]),
            new NavGroup('operations', [
                NavItem::placeholder('orders', 'orders', Can::OrdersView),
                NavItem::placeholder('catalog', 'catalog', Can::CatalogManage),
                NavItem::placeholder('finance', 'finance', Can::FinanceManage),
            ]),
            new NavGroup('governance', [
                NavItem::placeholder('risk', 'risk', Can::RiskManage),
                NavItem::placeholder('reports', 'reports', Can::ReportsView),
                NavItem::placeholder('audit', 'audit', Can::AuditView),
                NavItem::link('settings', 'settings.team', Can::UsersManage),
            ]),
            new NavGroup('help', [
                NavItem::placeholder('help', 'help', null),
            ], bottom: true),
            new NavGroup('settings', [
                NavItem::placeholder('team', 'settings/team', Can::UsersManage),
                NavItem::placeholder('policies', 'settings/policies', Can::PoliciesPropose),
            ], bottom: true),
        ];
    }

    public function shortcuts(): array
    {
        return [
            new NavShortcut('bank_link_late', 'banks', 'danger', ['link' => 'late']),
            new NavShortcut('merchant_applications', 'merchants', 'info', ['status' => 'applications']),
        ];
    }
}
