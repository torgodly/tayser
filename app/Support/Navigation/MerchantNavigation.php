<?php

declare(strict_types=1);

namespace App\Support\Navigation;

use App\Enums\Identity\Permissions\MerchantPermission as Can;

/**
 * Merchant portal sidebar (docs/spec/merchant-web.md §2): الرئيسية · المبيعات · المتجر · المالية, then help and
 * settings. Replace a `placeholder()` with `page()` when its screen is built.
 */
final class MerchantNavigation implements PortalNavigation
{
    public function groups(): array
    {
        return [
            new NavGroup('home', [
                NavItem::page('dashboard', 'dashboard', Can::DashboardView),
                NavItem::page('new_sale', 'sales.new', Can::SalesCreate),
                NavItem::placeholder('conversations', 'conversations', Can::ConversationsUse),
                NavItem::placeholder('reports', 'reports', Can::ReportsView),
            ]),
            new NavGroup('sales', [
                NavItem::page('orders', 'orders', Can::OrdersView),
                NavItem::page('delivery', 'delivery', Can::FulfilmentHandover)->activeOn('delivery.*'),
                NavItem::page('exchanges', 'exchanges', Can::ReplacementsManage),
                NavItem::placeholder('limit_requests', 'limit-requests', Can::LimitRequestsCreate),
            ]),
            new NavGroup('store', [
                NavItem::page('products', 'products', Can::ProductsView)->activeOn('products.*'),
                NavItem::placeholder('branches', 'branches', Can::UsersManage),
            ]),
            new NavGroup('finance', [
                NavItem::page('installments', 'installments', Can::InstallmentsView)->activeOn('installments.*'),
                NavItem::placeholder('tayser_dues', 'tayser-dues', Can::FinanceView),
                NavItem::placeholder('accounting', 'accounting', Can::FinanceView),
            ]),
            new NavGroup('help', [
                NavItem::placeholder('help', 'help', null),
            ], bottom: true),
            new NavGroup('settings', [
                NavItem::placeholder('store_profile', 'settings/store', Can::StoreProfileManage),
                NavItem::placeholder('acceptance', 'settings/acceptance', Can::BranchesManage),
                NavItem::placeholder('transfer_account', 'settings/transfer-account', Can::TransferAccountManage),
                NavItem::placeholder('security', 'settings/security', null),
            ], bottom: true),
        ];
    }

    public function shortcuts(): array
    {
        return [
            new NavShortcut('awaiting_reply', 'orders', 'warning', ['status' => 'new']),
            new NavShortcut('low_stock', 'products', 'danger', ['stock' => 'low']),
        ];
    }
}
