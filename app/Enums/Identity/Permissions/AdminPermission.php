<?php

declare(strict_types=1);

namespace App\Enums\Identity\Permissions;

/**
 * Everything a Tayser team member can be allowed to do (Admin Web, docs/spec/admin-web.md §1). Tayser never decides financing, so no customer or limit decision exists here (ADR 0003 §6).
 */
enum AdminPermission: string
{
    case DashboardView = 'admin.dashboard.view';
    case CustomersView = 'admin.customers.view';
    case CustomersReveal = 'admin.customers.reveal';
    case CustomersFlagLiftPropose = 'admin.customers.flag_lift_propose';
    case CustomersFlagLiftApprove = 'admin.customers.flag_lift_approve';
    case CustomersFreeze = 'admin.customers.freeze';
    case FraudDecisionApprove = 'admin.fraud.decision_approve';
    case MerchantsView = 'admin.merchants.view';
    case MerchantsOnboard = 'admin.merchants.onboard';
    case MerchantsVerifyOwnership = 'admin.merchants.verify_ownership';
    case MerchantsRatePropose = 'admin.merchants.rate_propose';
    case MerchantsRateApprove = 'admin.merchants.rate_approve';
    case MerchantsSuspensionPropose = 'admin.merchants.suspension_propose';
    case MerchantsSuspensionApprove = 'admin.merchants.suspension_approve';
    case BanksView = 'admin.banks.view';
    case BanksManualModePropose = 'admin.banks.manual_mode_propose';
    case BanksManualModeApprove = 'admin.banks.manual_mode_approve';
    case OrdersView = 'admin.orders.view';
    case ArbitrationDecide = 'admin.arbitration.decide';
    case CatalogManage = 'admin.catalog.manage';
    case CatalogModerate = 'admin.catalog.moderate';
    case BannersManage = 'admin.banners.manage';
    case FinanceManage = 'admin.finance.manage';
    case InstallmentSuspensionApprove = 'admin.finance.approve_installment_suspension';
    case LedgerExport = 'admin.ledger.export';
    case LedgerAdjust = 'admin.ledger.adjust';
    case LedgerAdjustmentApprove = 'admin.ledger.approve_adjustment';
    case RiskManage = 'admin.risk.manage';
    case TicketsManage = 'admin.tickets.manage';
    case ReportsView = 'admin.reports.view';
    case ApprovalsView = 'admin.approvals.view';
    case CashSwitchPropose = 'admin.cash_switch.propose';
    case CashSwitchApprove = 'admin.cash_switch.approve';
    case CashEmergencyStop = 'admin.cash_switch.emergency_stop';
    case DunningPropose = 'admin.dunning.propose';
    case DunningApprove = 'admin.dunning.approve';
    case PoliciesPropose = 'admin.policies.propose';
    case PoliciesApprove = 'admin.policies.approve';
    case OperationsSettingsManage = 'admin.operations_settings.manage';
    case UsersManage = 'admin.users.manage';
    case AuditView = 'admin.audit.view';
}
