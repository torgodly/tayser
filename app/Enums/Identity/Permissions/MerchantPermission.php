<?php

declare(strict_types=1);

namespace App\Enums\Identity\Permissions;

/**
 * Everything a merchant staff user can be allowed to do (Merchant Web, docs/spec/merchant-web.md §1).
 */
enum MerchantPermission: string
{
    case DashboardView = 'merchant.dashboard.view';
    case SalesCreate = 'merchant.sales.create';
    case OrdersView = 'merchant.orders.view';
    case OrdersRespond = 'merchant.orders.respond';
    case OrdersViewFinancials = 'merchant.orders.view_financials';
    case FulfilmentHandover = 'merchant.fulfilment.handover';
    case ProductsView = 'merchant.products.view';
    case ProductsManage = 'merchant.products.manage';
    case StockManage = 'merchant.stock.manage';
    case DriversManage = 'merchant.drivers.manage';
    case ReplacementsManage = 'merchant.replacements.manage';
    case LimitRequestsCreate = 'merchant.limit_requests.create';
    case InstallmentsView = 'merchant.installments.view';
    case FinanceView = 'merchant.finance.view';
    case FinanceExport = 'merchant.finance.export';
    case FinancePay = 'merchant.finance.pay';
    case ReportsView = 'merchant.reports.view';
    case ConversationsUse = 'merchant.conversations.use';
    case TicketsManage = 'merchant.tickets.manage';
    case BranchesViewAll = 'merchant.branches.view_all';
    case BranchesManage = 'merchant.branches.manage';
    case UsersManage = 'merchant.users.manage';
    case StoreProfileManage = 'merchant.store_profile.manage';
    case TransferAccountManage = 'merchant.transfer_account.manage';
    case AuditView = 'merchant.audit.view';
}
