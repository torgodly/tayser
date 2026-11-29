<?php

declare(strict_types=1);

namespace App\Actions\Activation;

use App\Actions\Customers\NotifyCustomer;
use App\Enums\Activation\ActivationRefusalReason;
use App\Enums\Customers\CustomerMessage;
use App\Enums\Governance\AuditEvent;
use App\Exceptions\Activation\ActivationRefused;
use App\Models\ActivationRequest;
use App\Models\User;
use App\States\Activation\AwaitingCustomer;
use App\States\Activation\UnderReview;
use App\Support\Activation\ActivationAudit;
use App\Support\Activation\LockedActivation;
use App\Support\Customers\MonthlyCapacityFormula;
use App\Support\Money\Lyd;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The assigned officer approves a request the match allows (B2-02, B2-03). The available amount is
 * always computed from the bank's salary: bank salary × policy ratio − deductions already on the
 * account. When the declared salary differs, the customer first sees the bank's figure and accepts
 * or corrects it (GS2-04); otherwise the customer is active at once.
 */
class ActivateCustomer
{
    use AsAction;

    public function handle(User $actor, ActivationRequest $request): ActivationRequest
    {
        Gate::forUser($actor)->authorize('decide', $request);

        return DB::transaction(function () use ($actor, $request): ActivationRequest {
            $locked = LockedActivation::decidableBy($actor, $request, UnderReview::class);
            $block = $locked->activationBlock();
            $salary = $locked->bankSalary();

            if ($block !== null || $salary === null) {
                throw new ActivationRefused($block ?? ActivationRefusalReason::NotBankCustomer);
            }

            $available = MonthlyCapacityFormula::forBank($locked->bank, $salary, $locked->bankExistingDeductions(), $locked->customer->limit_ratio_bps);
            $locked->forceFill([
                'approved_salary_amount' => $salary->dirham(),
                'available_amount' => $available->dirham(),
                'decided_at' => now(),
            ])->decidedBy()->associate($actor);

            return $locked->hasSalaryDifference()
                ? $this->awaitCustomer($actor, $locked, $available)
                : CompleteActivation::run($locked, $actor);
        });
    }

    private function awaitCustomer(User $actor, ActivationRequest $request, Lyd $available): ActivationRequest
    {
        $request->pauseDeadline();
        $request->status->transitionTo(AwaitingCustomer::class);

        ActivationAudit::record(AuditEvent::ActivationApprovedOnBankSalary, $actor, $request, UnderReview::$name, after: ['available_amount' => $available->dirham()]);
        NotifyCustomer::run($request->customer, CustomerMessage::ApprovedOnBankSalary, ['available' => $available->format()]);

        return $request;
    }
}
