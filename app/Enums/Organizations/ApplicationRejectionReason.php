<?php

declare(strict_types=1);

namespace App\Enums\Organizations;

/**
 * Why Tayser operations rejects a store application (A-3.1 «لماذا ترفض الانضمام؟»); "other" needs a
 * written note. The reason reaches the applicant, who can re-apply.
 */
enum ApplicationRejectionReason: string
{
    case CrMismatch = 'cr_mismatch';
    case ActivityNotAllowed = 'activity_not_allowed';
    case AccountInAnotherName = 'account_in_another_name';
    case Other = 'other';

    public function label(?string $locale = null): string
    {
        return __('organizations.enums.application_rejection_reason.'.$this->value, [], $locale);
    }

    public function requiresNote(): bool
    {
        return $this === self::Other;
    }
}
