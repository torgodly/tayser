<?php

declare(strict_types=1);

namespace App\Actions\LimitIncrease;

use App\Actions\Customers\NotifyCustomer;
use App\Actions\Customers\RecalculateCustomerAvailable;
use App\Enums\Governance\AuditEvent;
use App\Enums\LimitIncrease\LimitIncreaseAlert;
use App\Enums\LimitIncrease\LimitIncreaseMessage;
use App\Enums\LimitIncrease\LimitIncreaseRefusalReason;
use App\Exceptions\LimitIncrease\LimitIncreaseRefused;
use App\Models\Customer;
use App\Models\LimitIncreaseRequest;
use App\Models\User;
use App\States\LimitIncrease\Approved;
use App\States\LimitIncrease\PartiallyApproved;
use App\Support\Customers\LockedCustomer;
use App\Support\LimitIncrease\LimitIncreaseAudit;
use App\Support\LimitIncrease\LimitIncreaseMath;
use App\Support\LimitIncrease\LimitIncreaseNotifier;
use App\Support\Money\Lyd;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Raises the customer's limit for an approved request, inside the caller's transaction, on a
 * request the caller already locked at a bank step (GS4-05). The customer's own ratio becomes the
 * one that grows the limit by the approved increase, and the Customers domain recalculates the
 * monthly limit. The customer is texted the new limit; the store hears of the increase only.
 * An amount below the request is a partial approval (B-4.3). Unless a manager approved it
 * (`$managerApproved`, the recommendation path), the officer's authority is checked here, on the
 * locked customer row: a ratio above the bank's officer ratio refuses with
 * `above_officer_authority` (recommend it to the manager instead).
 */
class ApplyLimitIncrease
{
    use AsAction;

    public function handle(LimitIncreaseRequest $request, User $decider, Lyd $increase, bool $managerApproved): LimitIncreaseRequest
    {
        $this->ensureAmount($request, $increase);

        $customer = LockedCustomer::lock($request->customer_id, ['bank']);
        $previousRatio = LimitIncreaseMath::currentRatioBps($customer);
        $newRatio = $this->newRatio($customer, $increase);

        if (! $managerApproved && $newRatio > $request->bank->officer_limit_ratio_bps) {
            throw new LimitIncreaseRefused(LimitIncreaseRefusalReason::AboveOfficerAuthority);
        }

        $customer->forceFill(['limit_ratio_bps' => $newRatio])->save();
        $change = RecalculateCustomerAvailable::run($customer, $decider, "limit_increase:{$request->reference}", false);

        $from = $request->status->getValue();
        $request->forceFill([
            'approved_amount' => $increase->dirham(),
            'previous_ratio_bps' => $previousRatio,
            'approved_ratio_bps' => $newRatio,
            'decided_at' => now(),
            'closed_at' => now(),
        ])->decidedBy()->associate($decider);
        $partial = ! $increase->equals($request->requestedIncrease());
        $request->status->transitionTo($partial ? PartiallyApproved::class : Approved::class);

        $this->announce($request, $customer, $from, $previousRatio, $change->after);

        return $request;
    }

    private function announce(LimitIncreaseRequest $request, Customer $customer, string $from, int $previousRatio, Lyd $newLimit): void
    {
        $partial = $request->status instanceof PartiallyApproved;

        LimitIncreaseAudit::record(AuditEvent::LimitIncreaseApproved, $request->decidedBy, $request, $request->bank, $from, after: [
            'approved_amount' => $request->approved_amount,
            'ratio_bps' => ['before' => $previousRatio, 'after' => $request->approved_ratio_bps],
        ]);
        NotifyCustomer::run($customer, $partial ? LimitIncreaseMessage::PartiallyApproved : LimitIncreaseMessage::Approved, ['available' => $newLimit->format()]);
        LimitIncreaseNotifier::merchant($request, $partial ? LimitIncreaseAlert::PartiallyApproved : LimitIncreaseAlert::Approved);
    }

    private function ensureAmount(LimitIncreaseRequest $request, Lyd $increase): void
    {
        if (! $increase->isGreaterThan(Lyd::zero())) {
            throw new LimitIncreaseRefused(LimitIncreaseRefusalReason::InvalidAmount);
        }

        if ($increase->isGreaterThan($request->requestedIncrease())) {
            throw new LimitIncreaseRefused(LimitIncreaseRefusalReason::ExceedsRequested);
        }
    }

    /**
     * The ratio the customer needs, never above the whole salary; a customer the bank no longer
     * computes a limit for (no salary, rejected) cannot be raised.
     */
    private function newRatio(Customer $customer, Lyd $increase): int
    {
        if ($customer->bank_salary_amount === null || ! $customer->status->keepsCapacity()) {
            throw new LimitIncreaseRefused(LimitIncreaseRefusalReason::CustomerNotEligible);
        }

        $ratio = LimitIncreaseMath::ratioAfterBps($customer, $increase);

        return $ratio <= LimitIncreaseMath::WHOLE_SALARY_BPS ? $ratio : throw new LimitIncreaseRefused(LimitIncreaseRefusalReason::ExceedsSalary);
    }
}
