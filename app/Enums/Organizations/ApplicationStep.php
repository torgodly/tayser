<?php

declare(strict_types=1);

namespace App\Enums\Organizations;

/**
 * The eight steps of the store application (MW-0.4), in order; the applicant resumes from the
 * first one not yet completed.
 */
enum ApplicationStep: int
{
    case CommercialRegister = 1;
    case Business = 2;
    case OwnerPassport = 3;
    case Branches = 4;
    case Documents = 5;
    case TransferAccount = 6;
    case SalesSettings = 7;
    case Review = 8;

    public function label(?string $locale = null): string
    {
        return __('organizations.enums.application_step.'.$this->value, [], $locale);
    }

    public function next(): self
    {
        return self::tryFrom($this->value + 1) ?? self::Review;
    }
}
