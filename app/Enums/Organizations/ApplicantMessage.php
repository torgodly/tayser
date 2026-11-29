<?php

declare(strict_types=1);

namespace App\Enums\Organizations;

/**
 * Text messages the applicant receives on every application status change (MW-0.4: «نبلغك بكل
 * تحديث على الهاتف»).
 */
enum ApplicantMessage: string
{
    case Submitted = 'submitted';
    case MissingInfo = 'missing_info';
    case Rejected = 'rejected';
    case Approved = 'approved';
    case Activated = 'activated';

    /**
     * @param  array<string, string>  $replace
     */
    public function text(array $replace = [], ?string $locale = null): string
    {
        return __('organizations.sms.'.$this->value, $replace, $locale);
    }
}
