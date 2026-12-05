<?php

declare(strict_types=1);

namespace App\Enums\Replacements;

/**
 * Every expected refusal of the Replacements domain. Messages live in `lang/{ar,en}/replacements.php` under
 * `refusals.<value>`.
 */
enum ReplacementRefusalReason: string
{
    case NotDelivered = 'not_delivered';
    case ItemNotReplaceable = 'item_not_replaceable';
    case AlreadyRequested = 'already_requested';
    case PhotosRequired = 'photos_required';
    case TransitionNotAllowed = 'transition_not_allowed';
    case DeadlinePassed = 'deadline_passed';
    case NoteRequired = 'note_required';
    case ReasonNotAllowed = 'reason_not_allowed';
    case InspectionPhotosRequired = 'inspection_photos_required';
    case NoReplacementInBranch = 'no_replacement_in_branch';
    case BranchNotEligible = 'branch_not_eligible';
    case RejectionNotAllowed = 'rejection_not_allowed';
    case CodeInvalid = 'code_invalid';
    case CodeLocked = 'code_locked';
    case DisputeWindowClosed = 'dispute_window_closed';
    case NotDisputable = 'not_disputable';
    case DefectRequired = 'defect_required';

    public function field(): string
    {
        return match ($this) {
            self::CodeInvalid, self::CodeLocked => 'code',
            self::PhotosRequired, self::InspectionPhotosRequired => 'photos',
            self::NoteRequired => 'note',
            self::DefectRequired => 'description',
            self::ReasonNotAllowed => 'reason',
            self::NoReplacementInBranch, self::BranchNotEligible => 'branch',
            default => 'request',
        };
    }
}
