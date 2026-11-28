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
use BackedEnum;
use InvalidArgumentException;

/**
 * Cash switch: proposed by operations, approved by the general manager (docs/spec/admin-web.md §1.2).
 */
final readonly class CashSwitchChangeHandler implements ApprovalHandler
{
    public function __construct(private PlatformSettings $settings) {}

    public function requestPermission(): BackedEnum
    {
        return AdminPermission::CashSwitchPropose;
    }

    public function approvePermission(): BackedEnum
    {
        return AdminPermission::CashSwitchApprove;
    }

    public function currentValues(ApprovalPayload $payload): array
    {
        return ['mode' => $this->settings->cash_purchase_mode->value];
    }

    public function validate(ApprovalPayload $payload): void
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
