<?php

declare(strict_types=1);

namespace App\Actions\Organizations;

use App\Data\Organizations\MerchantDetails;
use App\Enums\Governance\ApprovalStatus;
use App\Enums\Governance\ApprovalType;
use App\Enums\Identity\MerchantRole;
use App\Models\ApprovalRequest;
use App\Models\Merchant;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Tayser's merchant drawer (A-3.2): rate p, branches, transfer account and any change to it, the
 * owner, the suspension reason, and pending rate or suspension proposals.
 */
class ShowMerchant
{
    use AsAction;

    public function handle(User $actor, Merchant $merchant): MerchantDetails
    {
        Gate::forUser($actor)->authorize('view', $merchant);

        $merchant->load([
            'branches',
            'activeTransferAccount.bank',
            'accountChangeRequests' => fn ($requests) => $requests->open()->with('account.bank'),
            'users' => fn ($users) => $users->holdingStaffRole([MerchantRole::Owner]),
        ]);

        $pending = ApprovalRequest::query()
            ->whereMorphedTo('subject', $merchant)
            ->whereIn('type', [ApprovalType::MerchantRateChange, ApprovalType::MerchantSuspension])
            ->where('status', ApprovalStatus::Pending)
            ->with('requestedBy')
            ->latest('id')
            ->get();

        return new MerchantDetails($merchant, $pending);
    }
}
