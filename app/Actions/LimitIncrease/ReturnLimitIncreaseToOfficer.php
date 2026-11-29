<?php

declare(strict_types=1);

namespace App\Actions\LimitIncrease;

use App\Enums\Governance\AuditEvent;
use App\Models\LimitIncreaseRequest;
use App\Models\User;
use App\States\LimitIncrease\AtBank;
use App\States\LimitIncrease\AwaitingBankManager;
use App\Support\LimitIncrease\LimitIncreaseAudit;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The officer withdrew their recommendation to the manager (CancelApproval on the
 * LimitIncreaseRecommendation): inside the caller's transaction, on a request the caller locked
 * while it waited for the manager, the recommendation is cleared and the request is back with the
 * bank's officers, under the same bank deadline. Neither the customer nor the store is told: for
 * them it never left the bank.
 */
class ReturnLimitIncreaseToOfficer
{
    use AsAction;

    public function handle(LimitIncreaseRequest $request, User $officer): LimitIncreaseRequest
    {
        $recommended = $request->recommended_amount;
        $request->forceFill([
            'recommended_amount' => null,
            'recommendation_note' => null,
            'recommended_at' => null,
            'recommended_by_id' => null,
        ]);
        $request->status->transitionTo(AtBank::class);

        LimitIncreaseAudit::record(AuditEvent::LimitIncreaseRecommendationWithdrawn, $officer, $request, $request->bank, AwaitingBankManager::$name, after: [
            'withdrawn_recommended_amount' => $recommended,
        ]);

        return $request;
    }
}
