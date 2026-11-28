<?php

declare(strict_types=1);

namespace App\Enums\Organizations;

use App\Enums\Identity\Portal;
use App\Models\Bank;
use App\Models\Merchant;
use App\Models\TayserOrganization;

/**
 * The kinds of organization a staff user can belong to; each value is also its morph alias.
 */
enum OrganizationType: string
{
    case Merchant = 'merchant';
    case Bank = 'bank';
    case Tayser = 'tayser';

    /**
     * The portal this organization's staff sign in to.
     */
    public function portal(): Portal
    {
        return match ($this) {
            self::Merchant => Portal::Merchant,
            self::Bank => Portal::Bank,
            self::Tayser => Portal::Admin,
        };
    }

    /**
     * @return class-string<Merchant|Bank|TayserOrganization>
     */
    public function modelClass(): string
    {
        return match ($this) {
            self::Merchant => Merchant::class,
            self::Bank => Bank::class,
            self::Tayser => TayserOrganization::class,
        };
    }
}
