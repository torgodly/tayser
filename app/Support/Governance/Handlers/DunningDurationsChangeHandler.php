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
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * Dunning durations: proposed by finance, approved by the general manager (docs/spec/rules.md R10.1 d).
 */
final readonly class DunningDurationsChangeHandler extends PlatformPolicyHandler implements ApprovalHandler
{
    public function __construct(private PlatformSettings $settings) {}

    public function payloadFrom(array $stored): ApprovalPayload
    {
        return DunningDurationsChange::fromArray($stored);
    }

    protected function proposePermission(): AdminPermission
    {
        return AdminPermission::DunningPropose;
    }

    protected function approvePermission(): AdminPermission
    {
        return AdminPermission::DunningApprove;
    }

    public function currentValues(ApprovalPayload $payload, ?Model $subject): array
    {
        return [
            'reminder_days' => $this->settings->dunning_reminder_days,
            'suspend_days' => $this->settings->dunning_suspend_days,
        ];
    }

    public function validate(ApprovalPayload $payload, ?Model $subject): void
    {
        if ($this->change($payload)->toArray() === $this->currentValues($payload, $subject)) {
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
