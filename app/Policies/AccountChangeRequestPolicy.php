<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Identity\Permissions\AdminPermission;
use App\Enums\Identity\Permissions\BankPermission;
use App\Enums\Identity\Permissions\MerchantPermission;
use App\Enums\Identity\Portal;
use App\Models\AccountChangeRequest;
use App\Models\Merchant;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Transfer-account changes are confirmed by two parties (GS9, B-6.2): the store's owner requests
 * them, Tayser operations verify the ownership, and the bank of the new account confirms the
 * beneficiary. Anyone else, and any other merchant or bank, does not see the request (404).
 */
class AccountChangeRequestPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isActive() && match ($actor->portal()) {
            Portal::Merchant => $actor->hasPermissionTo(MerchantPermission::TransferAccountManage),
            Portal::Bank => $actor->hasPermissionTo(BankPermission::MerchantAccountsConfirm),
            Portal::Admin => $actor->hasPermissionTo(AdminPermission::MerchantsView),
        };
    }

    public function view(User $actor, AccountChangeRequest $request): Response
    {
        if (! $this->isParty($actor, $request)) {
            return Response::denyAsNotFound();
        }

        return $this->viewAny($actor) ? Response::allow() : Response::deny();
    }

    /**
     * Requesting a change and confirming it with the code: the store's owner only (MW-11.4).
     */
    public function request(User $actor, Merchant $merchant): Response
    {
        if ($actor->portal() !== Portal::Merchant || ! $actor->belongsToOrganization($merchant)) {
            return Response::denyAsNotFound();
        }

        return $actor->isActive() && $actor->branch_id === null && $actor->hasPermissionTo(MerchantPermission::TransferAccountManage)
            ? Response::allow()
            : Response::deny();
    }

    /**
     * Tayser's ownership check, approving or rejecting (A-3.3).
     */
    public function verify(User $actor, AccountChangeRequest $request): Response
    {
        if ($actor->portal() !== Portal::Admin) {
            return $this->isParty($actor, $request) ? Response::deny() : Response::denyAsNotFound();
        }

        return $actor->isActive() && $actor->hasPermissionTo(AdminPermission::MerchantsVerifyOwnership) ? Response::allow() : Response::deny();
    }

    /**
     * The bank's beneficiary confirmation, approving or rejecting (B-6.2): the new account's bank.
     */
    public function confirmBeneficiary(User $actor, AccountChangeRequest $request): Response
    {
        if ($actor->portal() !== Portal::Bank) {
            return $this->isParty($actor, $request) ? Response::deny() : Response::denyAsNotFound();
        }

        if ($actor->organization_id !== $request->bank_id) {
            return Response::denyAsNotFound();
        }

        return $actor->isActive() && $actor->hasPermissionTo(BankPermission::MerchantAccountsConfirm) ? Response::allow() : Response::deny();
    }

    private function isParty(User $actor, AccountChangeRequest $request): bool
    {
        return match ($actor->portal()) {
            Portal::Admin => true,
            Portal::Bank => $actor->organization_id === $request->bank_id,
            Portal::Merchant => $actor->organization_id === $request->merchant_id,
        };
    }
}
