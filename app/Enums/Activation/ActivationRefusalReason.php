<?php

declare(strict_types=1);

namespace App\Enums\Activation;

/**
 * Stable reason codes for refusing an activation step (GS2-06): each one tells the customer or the
 * officer what to do next.
 */
enum ActivationRefusalReason: string
{
    case BankNotPartner = 'bank_not_partner';
    case NotEligible = 'not_eligible';
    case RequestAlreadyOpen = 'request_already_open';
    case NotBankCustomer = 'not_bank_customer';
    case NameMismatch = 'name_mismatch';
    case DataMismatch = 'data_mismatch';
    case JointAccountNotOwnSalary = 'joint_account_not_own_salary';
    case WrongStep = 'wrong_step';
    case AssignedToColleague = 'assigned_to_colleague';
    case OfficerNotEligible = 'officer_not_eligible';
    case DocumentAlreadyExtended = 'document_already_extended';
    case ReopenWindowClosed = 'reopen_window_closed';
    case CustomerChangedBank = 'customer_changed_bank';
    case NoteRequired = 'note_required';
    case InvalidDocument = 'invalid_document';

    public function message(): string
    {
        return __('activation.refusals.'.$this->value);
    }
}
