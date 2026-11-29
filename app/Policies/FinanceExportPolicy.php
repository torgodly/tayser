<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Identity\Permissions\AdminPermission;
use App\Enums\Identity\Permissions\MerchantPermission;
use App\Enums\Organizations\OrganizationType;
use App\Models\FinanceExport;
use App\Models\Merchant;
use App\Models\User;
use App\Policies\Concerns\ScopesFinanceActors;
use Illuminate\Auth\Access\Response;

/**
 * Finance exports (MW-7.6, A-7.3): the owner exports the store's own files
 * (`merchant.finance.export`), Tayser finance exports any store or the whole platform
 * (`admin.ledger.export`). An export belongs to the organization that made it.
 */
class FinanceExportPolicy
{
    use ScopesFinanceActors;

    /**
     * @param  Merchant|null  $merchant  the store the file is about; none for Tayser's platform-wide files
     */
    public function create(User $actor, ?Merchant $merchant = null): Response
    {
        if ($merchant === null) {
            return $this->tayser($actor, AdminPermission::LedgerExport);
        }

        return $this->eitherSide($actor, $merchant->id, MerchantPermission::FinanceExport, AdminPermission::LedgerExport);
    }

    public function share(User $actor, FinanceExport $export): Response
    {
        if ($actor->organization_type !== $export->organization_type || $actor->organization_id !== $export->organization_id) {
            return Response::denyAsNotFound();
        }

        $permission = $actor->organization_type === OrganizationType::Tayser->value ? AdminPermission::LedgerExport : MerchantPermission::FinanceExport;

        return $actor->isActive() && $actor->hasPermissionTo($permission) ? Response::allow() : Response::deny();
    }
}
