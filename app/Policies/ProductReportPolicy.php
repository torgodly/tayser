<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Identity\Permissions\AdminPermission;
use App\Models\ProductReport;
use App\Models\User;
use App\Policies\Concerns\ScopesCatalogActors;
use Illuminate\Auth\Access\Response;

/**
 * Product reports are reviewed by the Tayser moderation team only (A-6.1).
 */
class ProductReportPolicy
{
    use ScopesCatalogActors;

    public function viewAny(User $actor): Response
    {
        return $this->tayserStaff($actor, AdminPermission::CatalogModerate);
    }

    public function resolve(User $actor, ProductReport $report): Response
    {
        return $this->tayserStaff($actor, AdminPermission::CatalogModerate);
    }
}
