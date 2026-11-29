<?php

declare(strict_types=1);

namespace App\Actions\Organizations;

use App\Actions\Customers\RecalculateBankCustomerLimits;
use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Data\Organizations\BankLimitPolicyChange;
use App\Enums\Governance\AuditEvent;
use App\Models\ApprovalRequest;
use App\Models\Bank;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Applies an approved limit policy inside the decision's transaction (GS12-01). The customers'
 * monthly limits are recalculated once that transaction commits, by queued chunks
 * (RecalculateBankCustomerLimits), so a large bank never holds one long transaction.
 */
class ChangeBankLimitPolicy
{
    use AsAction;

    public function handle(Bank $bank, BankLimitPolicyChange $change, User $approver, ApprovalRequest $approval): Bank
    {
        $before = (new BankLimitPolicyChange($bank->limit_policy, $bank->base_ratio_bps, $bank->officer_limit_ratio_bps))->toArray();
        $bank->forceFill([
            'limit_policy' => $change->limitPolicy,
            'base_ratio_bps' => $change->baseRatioBps,
            'officer_limit_ratio_bps' => $change->officerLimitRatioBps,
        ])->save();

        RecordAuditEntry::run(new AuditRecord(
            event: AuditEvent::BankLimitPolicyChanged,
            actor: $approver,
            organization: $bank,
            subject: $bank,
            reason: $approval->reason,
            before: $before,
            after: $change->toArray(),
        ));

        $reason = "limit_policy:{$approval->public_id}";
        DB::afterCommit(fn () => RecalculateBankCustomerLimits::dispatch($bank, $reason, $approver));

        return $bank;
    }
}
