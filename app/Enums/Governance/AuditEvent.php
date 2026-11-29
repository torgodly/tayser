<?php

declare(strict_types=1);

namespace App\Enums\Governance;

/**
 * Every audited event (ADR 0003 §3). The value is stored as the entry's event and description.
 */
enum AuditEvent: string
{
    case SignedIn = 'identity.signed_in';
    case AccountLocked = 'identity.account_locked';
    case DeviceTrusted = 'identity.device_trusted';
    case DeviceTrustRevoked = 'identity.device_trust_revoked';
    case PasswordReset = 'identity.password_reset';
    case UserInvited = 'identity.user_invited';
    case InvitationAccepted = 'identity.invitation_accepted';
    case UserSuspended = 'identity.user_suspended';
    case ApprovalRequested = 'governance.approval_requested';
    case ApprovalApproved = 'governance.approval_approved';
    case ApprovalRejected = 'governance.approval_rejected';
    case ApprovalCancelled = 'governance.approval_cancelled';
    case ApprovalExpired = 'governance.approval_expired';
    case CashPurchaseModeChanged = 'governance.cash_purchase_mode_changed';
    case DunningDurationsChanged = 'governance.dunning_durations_changed';
    case CashEmergencyStopped = 'governance.cash_emergency_stopped';
    case SensitiveFieldRevealed = 'governance.sensitive_field_revealed';
    case LedgerAdjustmentPosted = 'ledger.adjustment_posted';
    case JournalEntryReversed = 'ledger.journal_entry_reversed';
    case LedgerExported = 'ledger.exported';
    case ActivationSubmitted = 'activation.submitted';
    case ActivationAssigned = 'activation.assigned';
    case ActivationDocumentRequested = 'activation.document_requested';
    case ActivationDocumentUploaded = 'activation.document_uploaded';
    case ActivationDocumentExtended = 'activation.document_extended';
    case ActivationDocumentExpired = 'activation.document_expired';
    case ActivationApprovedOnBankSalary = 'activation.approved_on_bank_salary';
    case ActivationSalaryCorrected = 'activation.salary_corrected';
    case ActivationActivated = 'activation.activated';
    case ActivationRejected = 'activation.rejected';
    case ActivationReopened = 'activation.reopened';
    case ActivationEscalated = 'activation.escalated';
    case CustomerSuspended = 'customers.suspended';
    case CustomerReinstated = 'customers.reinstated';
    case CustomerAvailableRecalculated = 'customers.available_recalculated';
    case SalaryUpdateRequested = 'customers.salary_update_requested';
    case SalaryUpdateConfirmed = 'customers.salary_update_confirmed';
    case SalaryUpdateRejected = 'customers.salary_update_rejected';
    case BankLimitPolicyChanged = 'organizations.bank_limit_policy_changed';
    case CategoryCreated = 'catalog.category_created';
    case CategoryUpdated = 'catalog.category_updated';
    case CategorySaleModeChanged = 'catalog.category_sale_mode_changed';
    case ProductCreated = 'catalog.product_created';
    case ProductUpdated = 'catalog.product_updated';
    case ProductPricesChanged = 'catalog.product_prices_changed';
    case ProductPublished = 'catalog.product_published';
    case ProductArchived = 'catalog.product_archived';
    case ProductHidden = 'catalog.product_hidden';
    case ProductUnhidden = 'catalog.product_unhidden';
    case StockAdjusted = 'catalog.stock_adjusted';
    case BundleSaved = 'catalog.bundle_saved';
    case BundleStatusChanged = 'catalog.bundle_status_changed';
    case ProductsImported = 'catalog.products_imported';
    case ProductQuestionHidden = 'catalog.product_question_hidden';
    case ProductReportDismissed = 'catalog.product_report_dismissed';
    case BannerSaved = 'catalog.banner_saved';
    case BannerStatusChanged = 'catalog.banner_status_changed';
    case LimitIncreaseRequested = 'limit_increase.requested';
    case LimitIncreaseWithdrawn = 'limit_increase.withdrawn';
    case LimitIncreaseConsented = 'limit_increase.consented';
    case LimitIncreaseDeclined = 'limit_increase.declined';
    case LimitIncreaseRecommended = 'limit_increase.recommended';
    case LimitIncreaseApproved = 'limit_increase.approved';
    case LimitIncreaseRejected = 'limit_increase.rejected';
    case LimitIncreaseExpired = 'limit_increase.expired';
    case MerchantApplicationSubmitted = 'organizations.application_submitted';
    case MerchantApplicationMissingInfo = 'organizations.application_missing_info';
    case MerchantApplicationRejected = 'organizations.application_rejected';
    case MerchantApplicationReopened = 'organizations.application_reopened';
    case MerchantApplicationApproved = 'organizations.application_approved';
    case MerchantAgreementAccepted = 'organizations.agreement_accepted';
    case MerchantRateChanged = 'organizations.merchant_rate_changed';
    case MerchantSuspended = 'organizations.merchant_suspended';
    case MerchantReinstated = 'organizations.merchant_reinstated';
    case BranchCreated = 'organizations.branch_created';
    case BranchUpdated = 'organizations.branch_updated';
    case BranchStatusChanged = 'organizations.branch_status_changed';
    case BranchDeleted = 'organizations.branch_deleted';
    case AccountChangeRequested = 'transfers.account_change_requested';
    case AccountOwnershipVerified = 'transfers.account_ownership_verified';
    case AccountBeneficiaryConfirmed = 'transfers.account_beneficiary_confirmed';
    case AccountChangeRejected = 'transfers.account_change_rejected';
    case OrderAccepted = 'orders.accepted';
    case OrderPartiallyAccepted = 'orders.partially_accepted';
    case OrderRejected = 'orders.rejected';
    case OrderTransferred = 'orders.transferred';
    case OrderResumed = 'orders.resumed';
    case BranchAcceptanceModeChanged = 'orders.acceptance_mode_changed';
    case DriverAdded = 'fulfilment.driver_added';
    case DriverUpdated = 'fulfilment.driver_updated';
    case DriverSuspended = 'fulfilment.driver_suspended';
    case DriverReactivated = 'fulfilment.driver_reactivated';
    case OrderHandedOver = 'fulfilment.order_handed_over';
    case PickupCodeLocked = 'fulfilment.pickup_code_locked';
    case DeliveryFailed = 'fulfilment.delivery_failed';
    case CashHandoverConfirmed = 'fulfilment.cash_handover_confirmed';
    case DriverCashSettled = 'fulfilment.driver_cash_settled';
}
