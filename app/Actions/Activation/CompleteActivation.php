<?php

declare(strict_types=1);

namespace App\Actions\Activation;

use App\Actions\Customers\NotifyCustomer;
use App\Enums\Customers\CustomerMessage;
use App\Enums\Governance\AuditEvent;
use App\Models\ActivationRequest;
use App\Models\User;
use App\States\Activation\Activated;
use App\States\Customers\Active;
use App\Support\Activation\ActivationAudit;
use App\Support\Customers\MonthlyCapacityFormula;
use App\Support\Money\Lyd;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Makes an approved request final, inside the caller's transaction: the customer becomes active
 * with the bank's salary, the deductions already on the account and the computed monthly capacity
 * (B-2.2 «تفعيل الحساب في تيسير»), and is told their available amount. The amount is computed again
 * under the bank's policy as it stands now: a customer who accepts the bank's salary later gets a
 * policy change made meanwhile (QA M4).
 */
class CompleteActivation
{
    use AsAction;

    /**
     * @param  User|null  $actor  the deciding officer, or null when the customer accepted the bank's salary
     */
    public function handle(ActivationRequest $request, ?User $actor): ActivationRequest
    {
        $from = $request->status->getValue();
        $customer = $request->customer;
        $available = MonthlyCapacityFormula::forBank(
            $request->bank,
            Lyd::ofDirham((int) $request->approved_salary_amount),
            $request->bankExistingDeductions(),
            $customer->limit_ratio_bps,
        );
        $request->forceFill(['deadline_paused_at' => null, 'available_amount' => $available->dirham()]);
        $request->status->transitionTo(Activated::class);

        $customer->forceFill([
            'bank_salary_amount' => $request->approved_salary_amount,
            'existing_deductions_amount' => $request->bankExistingDeductions()->dirham(),
            'available_amount' => $available->dirham(),
            'activated_at' => now(),
            'activated_by_id' => $request->decided_by_id,
        ])->bank()->associate($request->bank);
        $customer->status->transitionTo(Active::class);

        ActivationAudit::record(AuditEvent::ActivationActivated, $actor, $request, $from, after: ['available_amount' => $available->dirham()]);
        NotifyCustomer::run($customer, CustomerMessage::Activated, ['available' => $available->format()]);

        return $request;
    }
}
