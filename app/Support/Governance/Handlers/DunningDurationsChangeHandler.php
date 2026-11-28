<?php

declare(strict_types=1);

namespace App\Support\Governance\Handlers;

use App\Actions\Governance\ChangeDunningDurations;
use App\Data\Governance\DunningDurationsChange;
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
 * Dunning durations: proposed by finance, approved by the general manager (docs/spec/rules.md R10.1 d).
 */
final readonly class DunningDurationsChangeHandler implements ApprovalHandler
{
    public function __construct(private PlatformSettings $settings) {}

    public function requestPermission(): BackedEnum
    {
        return AdminPermission::DunningPropose;
    }

    public function approvePermission(): BackedEnum
    {
        return AdminPermission::DunningApprove;
    }

    public function currentValues(ApprovalPayload $payload): array
    {
        return [
            'reminder_days' => $this->settings->dunning_reminder_days,
            'suspend_days' => $this->settings->dunning_suspend_days,
        ];
    }

    public function validate(ApprovalPayload $payload): void
    {
        if ($this->change($payload)->toArray() === $this->currentValues($payload)) {
            throw new ProposalChangesNothing;
        }
    }

    public function apply(ApprovalRequest $request, User $approver): void
    {
        ChangeDunningDurations::run($this->change($request->proposedChange()), $approver, $request);
    }

    private function change(ApprovalPayload $payload): DunningDurationsChange
    {
        return $payload instanceof DunningDurationsChange ? $payload : throw new InvalidArgumentException('Expected a dunning durations change.');
    }
}
