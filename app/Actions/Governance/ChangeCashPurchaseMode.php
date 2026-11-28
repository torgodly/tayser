<?php

declare(strict_types=1);

namespace App\Actions\Governance;

use App\Data\Governance\AuditRecord;
use App\Enums\Governance\AuditEvent;
use App\Enums\Governance\CashPurchaseMode;
use App\Models\ApprovalRequest;
use App\Models\User;
use App\Settings\PlatformSettings;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Applies an approved cash-switch change. Only reachable through DecideApproval.
 */
class ChangeCashPurchaseMode
{
    use AsAction;

    public function __construct(private readonly PlatformSettings $settings) {}

    public function handle(CashPurchaseMode $mode, User $approver, ApprovalRequest $approval): void
    {
        $before = $this->settings->cash_purchase_mode;
        $this->settings->cash_purchase_mode = $mode;
        $this->settings->save();

        RecordAuditEntry::run(new AuditRecord(
            event: AuditEvent::CashPurchaseModeChanged,
            actor: $approver,
            organization: $approver->organization,
            subject: $approval,
            reason: $approval->reason,
            before: ['mode' => $before->value],
            after: ['mode' => $mode->value],
        ));
    }
}
