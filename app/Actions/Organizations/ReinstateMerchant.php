<?php

declare(strict_types=1);

namespace App\Actions\Organizations;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Enums\Governance\AuditEvent;
use App\Enums\Organizations\MerchantMessage;
use App\Enums\Organizations\MerchantStatus;
use App\Enums\Organizations\OnboardingAlert;
use App\Models\ApprovalRequest;
use App\Models\Merchant;
use App\Models\User;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Applies an approved reinstatement inside the decision's transaction: the store is active again,
 * its products return to the app and the suspension reason is cleared.
 */
class ReinstateMerchant
{
    use AsAction;

    public function handle(Merchant $merchant, User $approver, ApprovalRequest $approval): Merchant
    {
        $previousReason = $merchant->suspension_reason;
        $merchant->forceFill(['status' => MerchantStatus::Active, 'suspension_reason' => null, 'suspended_at' => null])->save();

        RecordAuditEntry::run(new AuditRecord(
            event: AuditEvent::MerchantReinstated,
            actor: $approver,
            organization: $approver->organization,
            subject: $merchant,
            reason: $approval->reason,
            before: ['status' => MerchantStatus::Suspended->value, 'suspension_reason' => $previousReason],
            after: ['status' => MerchantStatus::Active->value, 'approval' => $approval->public_id],
        ));
        NotifyMerchantOwners::run($merchant, MerchantMessage::Reinstated, OnboardingAlert::MerchantReinstated);

        return $merchant;
    }
}
