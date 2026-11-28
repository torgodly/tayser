<?php

declare(strict_types=1);

namespace App\Actions\Organizations;

use App\Actions\Customers\RecalculateCustomerAvailable;
use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Data\Organizations\BankLimitPolicyChange;
use App\Enums\Governance\AuditEvent;
use App\Models\ApprovalRequest;
use App\Models\Bank;
use App\Models\User;
use App\States\Customers\Active;
use App\States\Customers\Frozen;
use App\States\Customers\Suspended;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Applies an approved limit policy inside the decision's transaction (GS12-01) and recalculates the
 * monthly limit of every customer of the bank who has one. Returns how many limits changed.
 */
class ChangeBankLimitPolicy
{
    use AsAction;

    public function handle(Bank $bank, BankLimitPolicyChange $change, User $approver, ApprovalRequest $approval): int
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

        return $this->recalculate($bank, $approver, $approval);
    }

    private function recalculate(Bank $bank, User $approver, ApprovalRequest $approval): int
    {
        $changed = 0;
        $reason = "limit_policy:{$approval->public_id}";

        $bank->customers()
            ->whereIn('status', [Active::$name, Suspended::$name, Frozen::$name])
            ->whereNotNull('bank_salary_amount')
            ->chunkById(200, function ($customers) use ($bank, $approver, $reason, &$changed): void {
                foreach ($customers as $customer) {
                    $customer->setRelation('bank', $bank);
                    $changed += RecalculateCustomerAvailable::run($customer, $approver, $reason)->changed() ? 1 : 0;
                }
            });

        return $changed;
    }
}
