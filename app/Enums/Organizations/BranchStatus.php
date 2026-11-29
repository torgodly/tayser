<?php

declare(strict_types=1);

namespace App\Enums\Organizations;

/**
 * Whether a merchant branch is selling.
 */
enum BranchStatus: string
{
    case SettingUp = 'setting_up';
    case Active = 'active';
    case Inactive = 'inactive';

    public function label(?string $locale = null): string
    {
        return __('organizations.enums.branch_status.'.$this->value, [], $locale);
    }
}
