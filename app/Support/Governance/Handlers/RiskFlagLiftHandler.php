<?php

declare(strict_types=1);

namespace App\Support\Governance\Handlers;

use App\Actions\Risk\LiftRiskFlag;
use App\Data\Risk\RiskFlagLiftChange;
use App\Enums\Deductions\CollectionRefusalReason;
use App\Enums\Governance\ApprovalAbility;
use App\Enums\Identity\Permissions\AdminPermission;
use App\Enums\Identity\Portal;
use App\Enums\Risk\RiskFlagStatus;
use App\Exceptions\Deductions\CollectionRefused;
use App\Models\ApprovalRequest;
use App\Models\RiskFlag;
use App\Models\TayserOrganization;
use App\Models\User;
use App\Support\Governance\ApprovalHandler;
use App\Support\Governance\ApprovalPayload;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * Lifting a customer flag (GS7-04, admin-web.md §1.2): operations ask, risk and compliance approve,
 * never the same person (the engine's rule). Only an active flag can be asked about; asking marks it
 * `lift_requested` (ProposeRiskFlagLift), and only a flag still waiting is lifted when the approval
 * applies. Rejecting, withdrawing or letting the request expire returns the flag to `active`, still
 * blocking.
 */
final readonly class RiskFlagLiftHandler implements ApprovalHandler
{
    public function payloadFrom(array $stored): ApprovalPayload
    {
        return RiskFlagLiftChange::fromArray($stored);
    }

    public function authorize(ApprovalAbility $ability, User $actor, ?Model $subject, ApprovalPayload $payload): bool
    {
        $permission = $ability === ApprovalAbility::Request ? AdminPermission::CustomersFlagLiftPropose : AdminPermission::CustomersFlagLiftApprove;

        return $subject instanceof RiskFlag && $actor->portal() === Portal::Admin && $actor->hasPermissionTo($permission);
    }

    public function approverOrganization(User $requester, ?Model $subject): TayserOrganization
    {
        return TayserOrganization::current();
    }

    public function currentValues(ApprovalPayload $payload, ?Model $subject): array
    {
        return ['status' => $this->flag($subject)->status->value];
    }

    public function validate(ApprovalPayload $payload, ?Model $subject): void
    {
        if (! $this->flag($subject)->isActive()) {
            throw new CollectionRefused(CollectionRefusalReason::FlagNotActive);
        }
    }

    public function apply(ApprovalRequest $request, User $approver): void
    {
        $flag = $this->flag($request->subject);

        if (! $this->locked($flag)->isLiftRequested()) {
            throw new CollectionRefused(CollectionRefusalReason::FlagNotActive);
        }

        LiftRiskFlag::run($flag, $approver);
    }

    public function onRejected(ApprovalRequest $request, User $decider): void
    {
        $this->backToActive($this->flag($request->subject));
    }

    public function onCancelled(ApprovalRequest $request, User $requester): void
    {
        $this->backToActive($this->flag($request->subject));
    }

    public function onExpired(ApprovalRequest $request): void
    {
        $this->backToActive($this->flag($request->subject));
    }

    /**
     * The request is closed without a lift: the flag is active (and blocking) again, ready for a
     * new request. Runs inside the engine's decision or cancellation transaction.
     */
    private function backToActive(RiskFlag $flag): void
    {
        $locked = $this->locked($flag);

        if ($locked->isLiftRequested()) {
            $locked->forceFill(['status' => RiskFlagStatus::Active])->save();
        }
    }

    private function locked(RiskFlag $flag): RiskFlag
    {
        return RiskFlag::query()->lockForUpdate()->findOrFail($flag->id);
    }

    private function flag(?Model $subject): RiskFlag
    {
        return $subject instanceof RiskFlag ? $subject : throw new InvalidArgumentException('Expected a risk flag.');
    }
}
