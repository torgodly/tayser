<?php

declare(strict_types=1);

namespace App\Actions\LimitIncrease;

use App\Actions\Governance\DecideApproval;
use App\Data\LimitIncrease\ManagerLimitDecision;
use App\Enums\Governance\ApprovalDecision;
use App\Enums\Governance\ApprovalType;
use App\Enums\LimitIncrease\LimitIncreaseRefusalReason;
use App\Enums\LimitIncrease\LimitIncreaseRejectionReason;
use App\Exceptions\LimitIncrease\LimitIncreaseRefused;
use App\Models\ApprovalRequest;
use App\Models\LimitIncreaseRequest;
use App\Models\User;
use App\States\LimitIncrease\AwaitingBankManager;
use App\Support\LimitIncrease\LockedLimitIncrease;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The bank manager's second approval (B4-03, B4-04, GS4-06): a manager other than the recommender
 * approves the recommended increase or another one up to the request, or rejects it. The decision
 * goes through the maker-checker engine, which records it in the manager's name («الموافقة الثانية
 * تُسجّل باسمك») and applies the increase in the same transaction.
 */
class DecideLimitIncreaseRecommendation
{
    use AsAction;

    public function handle(User $actor, LimitIncreaseRequest $request, ManagerLimitDecision $decision): LimitIncreaseRequest
    {
        Gate::forUser($actor)->authorize('decideAboveOfficer', $request);

        return DB::transaction(function () use ($actor, $request, $decision): LimitIncreaseRequest {
            $locked = LockedLimitIncrease::in($request, AwaitingBankManager::class);
            $approval = $this->pendingApproval($locked);

            if ($decision->approves()) {
                $locked->forceFill(['approved_amount' => ($decision->increase ?? $locked->recommendedIncrease())?->dirham()])->save();
                DecideApproval::run($actor, $approval, ApprovalDecision::Approve, $decision->note);

                return $locked->refresh();
            }

            $reason = $decision->rejectionReason ?? LimitIncreaseRejectionReason::Other;
            DecideApproval::run($actor, $approval, ApprovalDecision::Reject, $decision->note ?? $reason->label());

            return CloseRejectedLimitIncrease::run($locked, $actor, $reason, $decision->note);
        });
    }

    private function pendingApproval(LimitIncreaseRequest $request): ApprovalRequest
    {
        $approval = $request->approvalRequests()->pending()->where('type', ApprovalType::LimitIncreaseRecommendation)->latest('id')->first();

        return $approval ?? throw new LimitIncreaseRefused(LimitIncreaseRefusalReason::WrongStep);
    }
}
