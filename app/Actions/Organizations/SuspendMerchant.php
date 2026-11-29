<?php

declare(strict_types=1);

namespace App\Actions\Organizations;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Enums\Governance\AuditEvent;
use App\Enums\Organizations\MerchantMessage;
use App\Enums\Organizations\MerchantStatus;
use App\Enums\Organizations\OnboardingAlert;
use App\Events\Organizations\MerchantSuspended;
use App\Models\ApprovalRequest;
use App\Models\Merchant;
use App\Models\User;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Applies an approved suspension inside the decision's transaction (A-3.2, A3-05): the store takes
 * no new orders from today and its products leave the app, existing orders complete, and the reason
 * is shown to the merchant. Customers are told through the MerchantSuspended event.
 */
class SuspendMerchant
{
    use AsAction;

    public function handle(Merchant $merchant, string $reason, User $approver, ApprovalRequest $approval): Merchant
    {
        $merchant->forceFill(['status' => MerchantStatus::Suspended, 'suspension_reason' => $reason, 'suspended_at' => now()])->save();

        RecordAuditEntry::run(new AuditRecord(
            event: AuditEvent::MerchantSuspended,
            actor: $approver,
            organization: $approver->organization,
            subject: $merchant,
            reason: $approval->reason,
            before: ['status' => MerchantStatus::Active->value],
            after: ['status' => MerchantStatus::Suspended->value, 'suspension_reason' => $reason, 'approval' => $approval->public_id],
        ));
        NotifyMerchantOwners::run($merchant, MerchantMessage::Suspended, OnboardingAlert::MerchantSuspended, ['reason' => $reason]);
        MerchantSuspended::dispatch($merchant, $reason);

        return $merchant;
    }
}
