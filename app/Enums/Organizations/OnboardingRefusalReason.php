<?php

declare(strict_types=1);

namespace App\Enums\Organizations;

/**
 * Stable reason codes for refusing an onboarding, merchant or branch step, each with a message the
 * applicant or staff member can act on.
 */
enum OnboardingRefusalReason: string
{
    case PhoneRegistered = 'phone_registered';
    case CrAlreadyRegistered = 'cr_already_registered';
    case PassportExpired = 'passport_expired';
    case HolderMismatch = 'holder_mismatch';
    case InvalidIban = 'invalid_iban';
    case BankNotPartner = 'bank_not_partner';
    case DocumentUnreadable = 'document_unreadable';
    case InvalidDocument = 'invalid_document';
    case WrongStep = 'wrong_step';
    case Incomplete = 'incomplete';
    case ConsentsRequired = 'consents_required';
    case NoteRequired = 'note_required';
    case MissingItemsRequired = 'missing_items_required';
    case BranchHasOpenOrders = 'branch_has_open_orders';
    case BranchInUse = 'branch_in_use';
    case MerchantNotActive = 'merchant_not_active';
    case MerchantNotSuspended = 'merchant_not_suspended';

    public function message(): string
    {
        return __('organizations.refusals.'.$this->value);
    }
}
