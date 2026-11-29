<?php

declare(strict_types=1);

namespace App\Actions\LimitIncrease;

use App\Actions\Governance\LoadActiveReveals;
use App\Contracts\Customers\CommittedObligations;
use App\Data\LimitIncrease\BankLimitIncreaseReview;
use App\Data\LimitIncrease\BankLimitIncreaseRow;
use App\Enums\Governance\ApprovalType;
use App\Enums\Governance\SensitiveField;
use App\Enums\Identity\Portal;
use App\Models\LimitIncreaseRequest;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * One request in the bank's review drawer (B-4.1, B-4.2) for the customer's bank or for Tayser:
 * the salary is masked unless the viewer revealed it (ADR 0003 §4), with the obligations already
 * on it and the deduction ratio before and after the increase.
 */
class ShowBankLimitIncreaseRequest
{
    use AsAction;

    public function __construct(private readonly CommittedObligations $obligations) {}

    public function handle(User $viewer, LimitIncreaseRequest $request): BankLimitIncreaseReview
    {
        Gate::forUser($viewer)->authorize('view', $request);

        if ($viewer->portal() === Portal::Merchant || ! $request->reachedBank()) {
            throw new AuthorizationException;
        }

        $request->loadMissing(['customer.bank', 'bank', 'merchant', 'recommendedBy', 'decidedBy']);
        $customer = $request->customer;
        $salary = $customer->bankSalary();
        $approval = $request->approvalRequests()->where('type', ApprovalType::LimitIncreaseRecommendation)->latest('id')->value('public_id');

        return new BankLimitIncreaseReview(
            BankLimitIncreaseRow::present($request, now()),
            $salary === null ? null : LoadActiveReveals::run($viewer, [$customer])->present($customer, SensitiveField::Salary, $salary),
            $customer->existingDeductions(),
            $this->obligations->monthlyTotal($customer),
            is_string($approval) ? $approval : null,
        );
    }
}
