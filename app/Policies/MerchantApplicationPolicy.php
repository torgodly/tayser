<?php

declare(strict_types=1);

namespace App\Policies;

use App\Data\Organizations\VerifiedApplicant;
use App\Enums\Identity\Permissions\AdminPermission;
use App\Enums\Identity\Portal;
use App\Models\MerchantApplication;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Store applications (MW-0.4, A-3.1). The public applicant reaches only the application of the
 * phone they verified, and never through a staff session; Tayser operations review; merchants and
 * banks never see applications (404).
 */
class MerchantApplicationPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isActive() && $actor->portal() === Portal::Admin && $actor->hasPermissionTo(AdminPermission::MerchantsView);
    }

    public function view(User $actor, MerchantApplication $application): Response
    {
        if ($actor->portal() !== Portal::Admin) {
            return Response::denyAsNotFound();
        }

        return $this->viewAny($actor) ? Response::allow() : Response::deny();
    }

    /**
     * Asking for missing items, rejecting and approving (A-3.1, single confirmation).
     */
    public function review(User $actor, MerchantApplication $application): Response
    {
        if ($actor->portal() !== Portal::Admin) {
            return Response::denyAsNotFound();
        }

        return $actor->isActive() && $actor->hasPermissionTo(AdminPermission::MerchantsOnboard) ? Response::allow() : Response::deny();
    }

    /**
     * Filling in, submitting, re-applying and accepting the agreement: only the verified phone.
     */
    public function edit(?User $actor, MerchantApplication $application, VerifiedApplicant $applicant): Response
    {
        return $actor === null && $applicant->owns($application) ? Response::allow() : Response::denyAsNotFound();
    }
}
