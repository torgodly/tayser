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
}
