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
}
