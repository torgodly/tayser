<?php

declare(strict_types=1);

namespace App\Enums\Identity\Permissions;

/**
 * Everything a bank staff user can be allowed to do (Bank Web, docs/spec/bank-web.md §1).
 */
enum BankPermission: string
{
    case DashboardView = 'bank.dashboard.view';
    case ActivationsReview = 'bank.activations.review';
    case ActivationsReopen = 'bank.activations.reopen';
    case ActivationsAssign = 'bank.activations.assign';
    case CustomersView = 'bank.customers.view';
    case CustomersReveal = 'bank.customers.reveal';
    case CustomersSuspend = 'bank.customers.suspend';
    case SalaryUpdatesApprove = 'bank.salary_updates.approve';
    case LimitsDecide = 'bank.limits.decide';
    case LimitsDecideAboveOfficer = 'bank.limits.decide_above_officer';
    case DeductionsManage = 'bank.deductions.manage';
    case MonthClose = 'bank.month.close';
    case TransfersManage = 'bank.transfers.manage';
    case MerchantAccountsConfirm = 'bank.merchant_accounts.confirm';
    case RiskManage = 'bank.risk.manage';
    case AccountingView = 'bank.accounting.view';
    case AccountingAdjust = 'bank.accounting.adjust';
    case AccountingApproveAdjustment = 'bank.accounting.approve_adjustment';
    case ReportsView = 'bank.reports.view';
    case ConversationsUse = 'bank.conversations.use';
    case UsersManage = 'bank.users.manage';
    case PolicyPropose = 'bank.policy.propose';
    case PolicyApprove = 'bank.policy.approve';
    case IntegrationManage = 'bank.integration.manage';
    case AuditView = 'bank.audit.view';
}
