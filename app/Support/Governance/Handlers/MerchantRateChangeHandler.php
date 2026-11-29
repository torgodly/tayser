<?php

declare(strict_types=1);

namespace App\Support\Governance\Handlers;

use App\Actions\Organizations\ChangeMerchantRate;
use App\Data\Organizations\MerchantRateChange;
use App\Enums\Identity\Permissions\AdminPermission;
use App\Exceptions\Governance\ProposalChangesNothing;
use App\Models\ApprovalRequest;
use App\Models\User;
use App\Support\Governance\ApprovalHandler;
use App\Support\Governance\ApprovalPayload;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * A merchant's rate p (A-3.2, A3-04): proposed by operations, approved by the general manager. The
 * current rate stays until approval; the new one applies to new orders only.
 */
final readonly class MerchantRateChangeHandler extends MerchantApprovalHandler implements ApprovalHandler
{
    public function payloadFrom(array $stored): ApprovalPayload
    {
        return MerchantRateChange::fromArray($stored);
    }

    protected function proposePermission(): AdminPermission
    {
        return AdminPermission::MerchantsRatePropose;
    }

    protected function approvePermission(): AdminPermission
    {
        return AdminPermission::MerchantsRateApprove;
    }

    public function currentValues(ApprovalPayload $payload, ?Model $subject): array
    {
        return ['rate_bps' => $this->merchant($subject)->rate_bps];
    }

    public function validate(ApprovalPayload $payload, ?Model $subject): void
    {
        if ($this->change($payload)->rateBps === $this->merchant($subject)->rate_bps) {
            throw new ProposalChangesNothing;
        }
    }

    public function apply(ApprovalRequest $request, User $approver): void
    {
        ChangeMerchantRate::run($this->merchant($request->subject), $this->change($request->proposedChange()), $approver, $request);
    }

    private function change(ApprovalPayload $payload): MerchantRateChange
    {
        return $payload instanceof MerchantRateChange ? $payload : throw new InvalidArgumentException('Expected a merchant rate change.');
    }
}
