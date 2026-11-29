<?php

declare(strict_types=1);

namespace App\Actions\Organizations;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Data\Organizations\MerchantRateChange;
use App\Enums\Governance\AuditEvent;
use App\Enums\Organizations\MerchantMessage;
use App\Enums\Organizations\OnboardingAlert;
use App\Models\ApprovalRequest;
use App\Models\Merchant;
use App\Models\User;
use App\Support\Organizations\RatePercent;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Applies an approved rate p inside the decision's transaction (A-3.2). Orders already placed keep
 * the rate in their snapshot (ADR 0002 §7), so the new rate reaches new orders only.
 */
class ChangeMerchantRate
{
    use AsAction;

    public function handle(Merchant $merchant, MerchantRateChange $change, User $approver, ApprovalRequest $approval): Merchant
    {
        $before = $merchant->rate_bps;
        $merchant->forceFill(['rate_bps' => $change->rateBps])->save();

        RecordAuditEntry::run(new AuditRecord(
            event: AuditEvent::MerchantRateChanged,
            actor: $approver,
            organization: $approver->organization,
            subject: $merchant,
            reason: $approval->reason,
            before: ['rate_bps' => $before],
            after: ['rate_bps' => $change->rateBps, 'approval' => $approval->public_id],
        ));
        NotifyMerchantOwners::run($merchant, MerchantMessage::RateChanged, OnboardingAlert::RateChanged, ['rate' => RatePercent::format($change->rateBps)]);

        return $merchant;
    }
}
