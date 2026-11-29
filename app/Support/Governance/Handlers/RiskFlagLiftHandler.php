<?php

declare(strict_types=1);

namespace App\Support\Governance\Handlers;

use App\Actions\Risk\LiftRiskFlag;
use App\Data\Risk\RiskFlagLiftChange;
use App\Enums\Deductions\CollectionRefusalReason;
use App\Enums\Governance\ApprovalAbility;
use App\Enums\Identity\Permissions\AdminPermission;
use App\Enums\Identity\Portal;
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
 * never the same person (the engine's rule). Only an active flag can be lifted, checked when asking
 * and again when the approval applies.
 */
final readonly class RiskFlagLiftHandler implements ApprovalHandler
{
    use IgnoresClosedProposals;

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
        $this->validate($request->proposedChange(), $flag);

        LiftRiskFlag::run($flag, $approver);
    }

    private function flag(?Model $subject): RiskFlag
    {
        return $subject instanceof RiskFlag ? $subject : throw new InvalidArgumentException('Expected a risk flag.');
    }
}
