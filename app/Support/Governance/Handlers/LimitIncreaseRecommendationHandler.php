<?php

declare(strict_types=1);

namespace App\Support\Governance\Handlers;

use App\Actions\LimitIncrease\ApplyLimitIncrease;
use App\Actions\LimitIncrease\CloseRejectedLimitIncrease;
use App\Actions\LimitIncrease\ReturnLimitIncreaseToOfficer;
use App\Data\LimitIncrease\LimitIncreaseRecommendation;
use App\Enums\Governance\ApprovalAbility;
use App\Enums\Identity\Permissions\BankPermission;
use App\Enums\LimitIncrease\LimitIncreaseRefusalReason;
use App\Enums\LimitIncrease\LimitIncreaseRejectionReason;
use App\Exceptions\LimitIncrease\LimitIncreaseRefused;
use App\Models\ApprovalRequest;
use App\Models\Bank;
use App\Models\LimitIncreaseRequest;
use App\Models\User;
use App\States\LimitIncrease\AtBank;
use App\States\LimitIncrease\AwaitingBankManager;
use App\Support\Governance\ApprovalHandler;
use App\Support\Governance\ApprovalPayload;
use App\Support\LimitIncrease\LockedLimitIncrease;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * A limit increase above the officer's authority (B-4.2, R10.2): an officer of the customer's bank
 * recommends it, and only when the resulting ratio exceeds the bank's officer ratio (below it the
 * officer decides alone); a bank manager other than the recommender decides. The manager may
 * approve a different amount (B-4.3): DecideLimitIncreaseRecommendation records it on the request
 * as the approved amount, in the same transaction, before the engine applies; without one, the
 * recommended amount applies.
 */
final readonly class LimitIncreaseRecommendationHandler implements ApprovalHandler
{
    public function payloadFrom(array $stored): ApprovalPayload
    {
        return LimitIncreaseRecommendation::fromArray($stored);
    }

    public function authorize(ApprovalAbility $ability, User $actor, ?Model $subject, ApprovalPayload $payload): bool
    {
        if (! $subject instanceof LimitIncreaseRequest || ! $payload instanceof LimitIncreaseRecommendation || ! $actor->belongsToOrganization($subject->bank)) {
            return false;
        }

        return $ability === ApprovalAbility::Request
            ? $actor->hasPermissionTo(BankPermission::LimitsDecide) && $payload->ratioAfterBps > $subject->bank->officer_limit_ratio_bps
            : $actor->hasPermissionTo(BankPermission::LimitsDecideAboveOfficer);
    }

    public function approverOrganization(User $requester, ?Model $subject): Bank
    {
        return $this->request($subject)->bank;
    }

    public function currentValues(ApprovalPayload $payload, ?Model $subject): array
    {
        $request = $this->request($subject);

        return [
            'status' => $request->status->getValue(),
            'requested_amount' => $request->requested_amount,
            'officer_limit_ratio_bps' => $request->bank->officer_limit_ratio_bps,
        ];
    }

    public function validate(ApprovalPayload $payload, ?Model $subject): void
    {
        $request = $this->request($subject);

        if (! $request->status instanceof AtBank && ! $request->status instanceof AwaitingBankManager) {
            throw new LimitIncreaseRefused(LimitIncreaseRefusalReason::WrongStep);
        }

        if (! $payload instanceof LimitIncreaseRecommendation || $payload->increase->isGreaterThan($request->requestedIncrease())) {
            throw new LimitIncreaseRefused(LimitIncreaseRefusalReason::ExceedsRequested);
        }
    }

    public function apply(ApprovalRequest $request, User $approver): void
    {
        $payload = $request->proposedChange();
        $this->validate($payload, $request->subject);
        $recommended = $payload instanceof LimitIncreaseRecommendation ? $payload->increase : throw new InvalidArgumentException('Expected a limit-increase recommendation.');

        $locked = LockedLimitIncrease::in($this->request($request->subject), AwaitingBankManager::class);

        ApplyLimitIncrease::run($locked, $approver, $locked->approvedIncrease() ?? $recommended, managerApproved: true);
    }

    /**
     * The manager rejected the recommendation from the approvals inbox: the bank rejected the
     * request (30-day block, the customer texted, the store told). A request already closed by
     * DecideLimitIncreaseRecommendation, or past its bank deadline (the expiry closes it), is left.
     */
    public function onRejected(ApprovalRequest $request, User $decider): void
    {
        $locked = $this->awaitingManager($request);
        $note = $request->decision_note === null || trim($request->decision_note) === '' ? __('limit_increase.manager_rejected') : $request->decision_note;

        if ($locked !== null) {
            CloseRejectedLimitIncrease::run($locked, $decider, LimitIncreaseRejectionReason::Other, $note);
        }
    }

    /**
     * The officer withdrew the recommendation: the request goes back to the bank's officers.
     */
    public function onCancelled(ApprovalRequest $request, User $requester): void
    {
        $locked = $this->awaitingManager($request);

        if ($locked !== null) {
            ReturnLimitIncreaseToOfficer::run($locked, $requester);
        }
    }

    /**
     * Nothing to do: the recommendation shares the request's bank deadline, and the limit-increase
     * expiry (`limit-increase:expire`) closes the request and its pending approval together.
     */
    public function onExpired(ApprovalRequest $request): void {}

    private function awaitingManager(ApprovalRequest $approval): ?LimitIncreaseRequest
    {
        $locked = LockedLimitIncrease::lock($this->request($approval->subject));

        return $locked->status instanceof AwaitingBankManager && ! LockedLimitIncrease::deadlinePassed($locked) ? $locked : null;
    }

    private function request(?Model $subject): LimitIncreaseRequest
    {
        return $subject instanceof LimitIncreaseRequest ? $subject : throw new InvalidArgumentException('Expected a limit-increase request.');
    }
}
