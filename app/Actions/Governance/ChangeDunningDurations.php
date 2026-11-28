<?php

declare(strict_types=1);

namespace App\Actions\Governance;

use App\Data\Governance\AuditRecord;
use App\Data\Governance\DunningDurationsChange;
use App\Enums\Governance\AuditEvent;
use App\Models\ApprovalRequest;
use App\Models\User;
use App\Settings\PlatformSettings;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Applies approved dunning durations. Only reachable through DecideApproval.
 */
class ChangeDunningDurations
{
    use AsAction;

    public function __construct(private readonly PlatformSettings $settings) {}

    public function handle(DunningDurationsChange $change, User $approver, ApprovalRequest $approval): void
    {
        $before = [
            'reminder_days' => $this->settings->dunning_reminder_days,
            'suspend_days' => $this->settings->dunning_suspend_days,
        ];

        $this->settings->dunning_reminder_days = $change->reminderDays;
        $this->settings->dunning_suspend_days = $change->suspendDays;
        $this->settings->save();

        RecordAuditEntry::run(new AuditRecord(
            event: AuditEvent::DunningDurationsChanged,
            actor: $approver,
            organization: $approver->organization,
            subject: $approval,
            reason: $approval->reason,
            before: $before,
            after: $change->toArray(),
        ));
    }
}
