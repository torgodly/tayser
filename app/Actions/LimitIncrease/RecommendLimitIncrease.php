<?php

declare(strict_types=1);

namespace App\Actions\LimitIncrease;

use App\Actions\Governance\RequestApproval;
use App\Data\LimitIncrease\LimitIncreaseRecommendation;
use App\Enums\Governance\AuditEvent;
use App\Enums\LimitIncrease\LimitIncreaseAlert;
use App\Enums\LimitIncrease\LimitIncreaseRefusalReason;
use App\Exceptions\LimitIncrease\LimitIncreaseRefused;
use App\Models\ApprovalRequest;
use App\Models\LimitIncreaseRequest;
use App\Models\User;
use App\States\LimitIncrease\AtBank;
use App\States\LimitIncrease\AwaitingBankManager;
use App\Support\LimitIncrease\LimitIncreaseAudit;
use App\Support\LimitIncrease\LimitIncreaseMath;
use App\Support\LimitIncrease\LimitIncreaseNotifier;
use App\Support\LimitIncrease\LockedLimitIncrease;
use App\Support\Money\Lyd;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Above the officer's authority (B4-02, GS4-06): the officer sends the request to the bank's
 * managers with a recommended increase (e.g. «قبول جزئي 50%») through the maker-checker engine.
 * The request waits for the manager, the officer sees it read-only, and the managers are told.
 * An increase within the officer's ratio is refused: the officer decides it alone.
 */
class RecommendLimitIncrease
{
    use AsAction;

    public function handle(User $actor, LimitIncreaseRequest $request, Lyd $increase, string $note): ApprovalRequest
    {
        Gate::forUser($actor)->authorize('decide', $request);
        $note = trim($note);

        if ($note === '') {
            throw new LimitIncreaseRefused(LimitIncreaseRefusalReason::NoteRequired);
        }

        return DB::transaction(function () use ($actor, $request, $increase, $note): ApprovalRequest {
            $locked = LockedLimitIncrease::in($request, AtBank::class);
            $ratioAfter = $this->ratioAfter($locked, $increase);
            $approval = RequestApproval::run($actor, new LimitIncreaseRecommendation($increase, $ratioAfter), $note, $locked);

            $locked->forceFill([
                'recommended_amount' => $increase->dirham(),
                'recommendation_note' => $note,
                'recommended_at' => now(),
            ])->recommendedBy()->associate($actor);
            $locked->status->transitionTo(AwaitingBankManager::class);

            LimitIncreaseAudit::record(AuditEvent::LimitIncreaseRecommended, $actor, $locked, $locked->bank, AtBank::$name, $note, [
                'recommended_amount' => $increase->dirham(),
                'ratio_after_bps' => $ratioAfter,
            ]);
            LimitIncreaseNotifier::bankManagers($locked, LimitIncreaseAlert::NeedsManager, $actor);

            return $approval;
        });
    }

    private function ratioAfter(LimitIncreaseRequest $request, Lyd $increase): int
    {
        if (! $increase->isGreaterThan(Lyd::zero())) {
            throw new LimitIncreaseRefused(LimitIncreaseRefusalReason::InvalidAmount);
        }

        if ($increase->isGreaterThan($request->requestedIncrease())) {
            throw new LimitIncreaseRefused(LimitIncreaseRefusalReason::ExceedsRequested);
        }

        $ratio = LimitIncreaseMath::ratioAfterBps($request->customer, $increase);

        return match (true) {
            $ratio > LimitIncreaseMath::WHOLE_SALARY_BPS => throw new LimitIncreaseRefused(LimitIncreaseRefusalReason::ExceedsSalary),
            $ratio <= $request->bank->officer_limit_ratio_bps => throw new LimitIncreaseRefused(LimitIncreaseRefusalReason::WithinOfficerAuthority),
            default => $ratio,
        };
    }
}
