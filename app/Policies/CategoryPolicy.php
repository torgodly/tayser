<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Identity\Permissions\AdminPermission;
use App\Models\Category;
use App\Models\User;
use App\Policies\Concerns\ScopesCatalogActors;
use Illuminate\Auth\Access\Response;

/**
 * Categories are Tayser content (A-6.2): the content team (and the general manager) creates,
 * renames and makes them cash-only. Every staff member can read them.
 */
class CategoryPolicy
{
    use ScopesCatalogActors;

    public function viewAny(User $actor): bool
    {
        return $actor->isActive();
    }

    public function create(User $actor): Response
    {
        return $this->tayserStaff($actor, AdminPermission::CatalogManage);
    }

    public function update(User $actor, Category $category): Response
    {
        return $this->tayserStaff($actor, AdminPermission::CatalogManage);
    }
}
