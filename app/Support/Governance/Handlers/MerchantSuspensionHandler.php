<?php

declare(strict_types=1);

namespace App\Support\Governance\Handlers;

use App\Actions\Organizations\ReinstateMerchant;
use App\Actions\Organizations\SuspendMerchant;
use App\Data\Organizations\MerchantSuspensionChange;
use App\Enums\Identity\Permissions\AdminPermission;
use App\Enums\Organizations\MerchantStatus;
use App\Enums\Organizations\OnboardingRefusalReason;
use App\Exceptions\Organizations\OnboardingRefused;
use App\Models\ApprovalRequest;
use App\Models\User;
use App\Support\Governance\ApprovalHandler;
use App\Support\Governance\ApprovalPayload;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * Suspending a store, or reinstating it (A-3.2, A3-05): proposed by operations, approved by the
 * general manager («إرسال للموافقة»). Only an active store can be suspended and only a suspended one
 * reinstated; the state is checked again when the approval applies.
 */
final readonly class MerchantSuspensionHandler extends MerchantApprovalHandler implements ApprovalHandler
{
    public function payloadFrom(array $stored): ApprovalPayload
    {
        return MerchantSuspensionChange::fromArray($stored);
    }

    protected function proposePermission(): AdminPermission
    {
        return AdminPermission::MerchantsSuspensionPropose;
    }

    protected function approvePermission(): AdminPermission
    {
        return AdminPermission::MerchantsSuspensionApprove;
    }

    public function currentValues(ApprovalPayload $payload, ?Model $subject): array
    {
        $merchant = $this->merchant($subject);

        return ['status' => $merchant->status->value, 'suspension_reason' => $merchant->suspension_reason];
    }

    public function validate(ApprovalPayload $payload, ?Model $subject): void
    {
        $status = $this->merchant($subject)->status;

        if ($this->change($payload)->suspend && $status !== MerchantStatus::Active) {
            throw new OnboardingRefused(OnboardingRefusalReason::MerchantNotActive);
        }

        if (! $this->change($payload)->suspend && $status !== MerchantStatus::Suspended) {
            throw new OnboardingRefused(OnboardingRefusalReason::MerchantNotSuspended);
        }
    }

    public function apply(ApprovalRequest $request, User $approver): void
    {
        $change = $this->change($request->proposedChange());
        $merchant = $this->merchant($request->subject);
        $this->validate($change, $merchant);

        $change->suspend
            ? SuspendMerchant::run($merchant, (string) $change->merchantReason, $approver, $request)
            : ReinstateMerchant::run($merchant, $approver, $request);
    }

    private function change(ApprovalPayload $payload): MerchantSuspensionChange
    {
        return $payload instanceof MerchantSuspensionChange ? $payload : throw new InvalidArgumentException('Expected a merchant suspension change.');
    }
}
