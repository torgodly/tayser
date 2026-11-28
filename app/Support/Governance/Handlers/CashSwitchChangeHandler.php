<?php

declare(strict_types=1);

namespace App\Support\Governance\Handlers;

use App\Actions\Governance\ChangeCashPurchaseMode;
use App\Data\Governance\CashSwitchChange;
use App\Enums\Identity\Permissions\AdminPermission;
use App\Exceptions\Governance\ProposalChangesNothing;
use App\Models\ApprovalRequest;
use App\Models\User;
use App\Settings\PlatformSettings;
use App\Support\Governance\ApprovalHandler;
use App\Support\Governance\ApprovalPayload;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * Cash switch: proposed by operations, approved by the general manager (docs/spec/admin-web.md §1.2).
 */
final readonly class CashSwitchChangeHandler extends PlatformPolicyHandler implements ApprovalHandler
{
    public function __construct(private PlatformSettings $settings) {}

    public function payloadFrom(array $stored): ApprovalPayload
    {
        return CashSwitchChange::fromArray($stored);
    }

    protected function proposePermission(): AdminPermission
    {
        return AdminPermission::CashSwitchPropose;
    }

    protected function approvePermission(): AdminPermission
    {
        return AdminPermission::CashSwitchApprove;
    }

    public function currentValues(ApprovalPayload $payload, ?Model $subject): array
    {
        return ['mode' => $this->settings->cash_purchase_mode->value];
    }

    public function validate(ApprovalPayload $payload, ?Model $subject): void
    {
        if ($this->change($payload)->mode === $this->settings->cash_purchase_mode) {
            throw new ProposalChangesNothing;
        }
    }

    public function apply(ApprovalRequest $request, User $approver): void
    {
        ChangeCashPurchaseMode::run($this->change($request->proposedChange())->mode, $approver, $request);
    }

    private function change(ApprovalPayload $payload): CashSwitchChange
    {
        return $payload instanceof CashSwitchChange ? $payload : throw new InvalidArgumentException('Expected a cash switch change.');
    }
}
