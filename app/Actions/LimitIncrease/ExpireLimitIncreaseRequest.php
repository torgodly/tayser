<?php

declare(strict_types=1);

namespace App\Actions\LimitIncrease;

use App\Actions\Customers\NotifyCustomer;
use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Enums\Governance\ApprovalStatus;
use App\Enums\Governance\AuditEvent;
use App\Enums\LimitIncrease\LimitIncreaseAlert;
use App\Enums\LimitIncrease\LimitIncreaseMessage;
use App\Enums\LimitIncrease\LimitIncreaseStage;
use App\Models\ApprovalRequest;
use App\Models\LimitIncreaseRequest;
use App\States\LimitIncrease\AwaitingCustomer;
use App\States\LimitIncrease\Expired;
use App\Support\LimitIncrease\LimitIncreaseAudit;
use App\Support\LimitIncrease\LimitIncreaseNotifier;
use App\Support\LimitIncrease\LockedLimitIncrease;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Expires one request if its current deadline has passed; returns whether it did. The customer's
 * silence lets the store send again at once (MW-8.2). The bank's silence counts as a refusal
 * (GS4-07): the store is told, a new request waits 30 days, the customer is texted, the bank's
 * managers are alerted (B4-05) and a pending manager approval expires with it. The pending
 * approval is locked before the request, in the order the approvals engine uses.
 */
class ExpireLimitIncreaseRequest
{
    use AsAction;

    public function handle(LimitIncreaseRequest $request): bool
    {
        return DB::transaction(function () use ($request): bool {
            $request->approvalRequests()->pending()->orderBy('id')->lockForUpdate()->pluck('id');
            $locked = LockedLimitIncrease::lock($request);

            if (! LockedLimitIncrease::deadlinePassed($locked)) {
                return false;
            }

            $from = $locked->status->getValue();
            $atBank = ! $locked->status instanceof AwaitingCustomer;
            $locked->forceFill([
                'expired_stage' => $atBank ? LimitIncreaseStage::Bank : LimitIncreaseStage::Customer,
                'closed_at' => now(),
                'next_allowed_at' => $atBank ? now()->addDays(LimitIncreaseRequest::RETRY_AFTER_DAYS) : null,
            ]);
            $locked->status->transitionTo(Expired::class);

            LimitIncreaseAudit::record(AuditEvent::LimitIncreaseExpired, null, $locked, $atBank ? $locked->bank : $locked->merchant, $from, after: ['stage' => $locked->expired_stage?->value]);
            LimitIncreaseNotifier::merchant($locked, LimitIncreaseAlert::Expired);

            if ($atBank) {
                $this->expireAtBank($locked);
            }

            return true;
        });
    }

    private function expireAtBank(LimitIncreaseRequest $request): void
    {
        $request->approvalRequests()->pending()->each(function (ApprovalRequest $approval) use ($request): void {
            $approval->forceFill(['status' => ApprovalStatus::Expired])->save();
            RecordAuditEntry::run(new AuditRecord(
                event: AuditEvent::ApprovalExpired,
                actor: null,
                organization: $request->bank,
                subject: $approval,
                before: ['status' => ApprovalStatus::Pending->value],
                after: ['status' => ApprovalStatus::Expired->value],
            ));
        });

        LimitIncreaseNotifier::bankManagers($request, LimitIncreaseAlert::BankOverdue);
        NotifyCustomer::run($request->customer, LimitIncreaseMessage::BankDidNotAnswer, ['store' => $request->merchant->displayName()]);
    }
}
