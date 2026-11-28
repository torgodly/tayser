<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Identity\Permissions\AdminPermission;
use App\Models\Banner;
use App\Models\User;
use App\Policies\Concerns\ScopesCatalogActors;
use Illuminate\Auth\Access\Response;

/**
 * Banners are Tayser content (A-6.1): the content team drafts, publishes and withdraws them.
 */
class BannerPolicy
{
    use ScopesCatalogActors;

    public function create(User $actor): Response
    {
        return $this->tayserStaff($actor, AdminPermission::BannersManage);
    }

    public function update(User $actor, Banner $banner): Response
    {
        return $this->tayserStaff($actor, AdminPermission::BannersManage);
    }
}
