<?php

declare(strict_types=1);

namespace App\Enums\Fulfilment;

/**
 * Every expected refusal of the Fulfilment domain. Messages live in `lang/{ar,en}/fulfilment.php`
 * under `refusals.<value>`.
 */
enum FulfilmentRefusalReason: string
{
    case CodeInvalid = 'code_invalid';
    case CodeLocked = 'code_locked';
    case OtherBranch = 'other_branch';
    case OtherBranchUnnamed = 'other_branch_unnamed';
    case NotHandoverable = 'not_handoverable';
    case TransitionNotAllowed = 'transition_not_allowed';
    case NotDeliveryOrder = 'not_delivery_order';
    case DriverNotAssignable = 'driver_not_assignable';
    case PhoneInvalid = 'phone_invalid';
    case PhoneTaken = 'phone_taken';
    case NameRequired = 'name_required';
    case VehicleTooLong = 'vehicle_too_long';
    case BranchNotEligible = 'branch_not_eligible';
    case NoteRequired = 'note_required';
    case ChoiceWindowClosed = 'choice_window_closed';
    case SlotInvalid = 'slot_invalid';
    case NotAwaitingCash = 'not_awaiting_cash';
    case AmountInvalid = 'amount_invalid';
    case NoDiscrepancy = 'no_discrepancy';
    case AlreadySettled = 'already_settled';
    case NotDelivered = 'not_delivered';
    case AlreadyRated = 'already_rated';
    case StarsInvalid = 'stars_invalid';
    case CommentTooLong = 'comment_too_long';
    case TransferUnavailable = 'transfer_unavailable';

    public function field(): string
    {
        return match ($this) {
            self::CodeInvalid, self::CodeLocked, self::OtherBranch, self::OtherBranchUnnamed => 'code',
            self::PhoneInvalid, self::PhoneTaken => 'phone',
            self::NameRequired => 'name',
            self::VehicleTooLong => 'vehicle',
            self::BranchNotEligible => 'branch',
            self::DriverNotAssignable => 'driver',
            self::NoteRequired => 'note',
            self::SlotInvalid => 'scheduled_for',
            self::AmountInvalid => 'received_amount',
            self::StarsInvalid => 'stars',
            self::CommentTooLong => 'comment',
            default => 'order',
        };
    }
}
