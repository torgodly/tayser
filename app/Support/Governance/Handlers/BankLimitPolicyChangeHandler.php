<?php

declare(strict_types=1);

namespace App\Support\Governance\Handlers;

use App\Actions\Organizations\ChangeBankLimitPolicy;
use App\Data\Organizations\BankLimitPolicyChange;
use App\Enums\Governance\ApprovalAbility;
use App\Enums\Identity\Permissions\BankPermission;
use App\Exceptions\Governance\ProposalChangesNothing;
use App\Models\ApprovalRequest;
use App\Models\Bank;
use App\Models\User;
use App\Support\Governance\ApprovalHandler;
use App\Support\Governance\ApprovalPayload;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * A bank's limit policy (B-11.1, GS12-01): proposed by the bank's manager, approved by the bank's
 * system administrator; the current policy stays until approval, then customers' available amounts
 * are recalculated.
 */
final readonly class BankLimitPolicyChangeHandler implements ApprovalHandler
{
    use IgnoresClosedProposals;

    public function payloadFrom(array $stored): ApprovalPayload
    {
        return BankLimitPolicyChange::fromArray($stored);
    }

    public function authorize(ApprovalAbility $ability, User $actor, ?Model $subject, ApprovalPayload $payload): bool
    {
        if (! $subject instanceof Bank || ! $payload instanceof BankLimitPolicyChange || ! $actor->belongsToOrganization($subject)) {
            return false;
        }

        return $actor->hasPermissionTo($ability === ApprovalAbility::Request ? BankPermission::PolicyPropose : BankPermission::PolicyApprove);
    }

    public function approverOrganization(User $requester, ?Model $subject): Bank
    {
        return $this->bank($subject);
    }

    public function currentValues(ApprovalPayload $payload, ?Model $subject): array
    {
        $bank = $this->bank($subject);

        return (new BankLimitPolicyChange($bank->limit_policy, $bank->base_ratio_bps, $bank->officer_limit_ratio_bps))->toArray();
    }

    public function validate(ApprovalPayload $payload, ?Model $subject): void
    {
        if ($payload->toArray() === $this->currentValues($payload, $subject)) {
            throw new ProposalChangesNothing;
        }
    }

    public function apply(ApprovalRequest $request, User $approver): void
    {
        $change = $request->proposedChange();

        ChangeBankLimitPolicy::run(
            $this->bank($request->subject),
            $change instanceof BankLimitPolicyChange ? $change : throw new InvalidArgumentException('Expected a bank limit policy change.'),
            $approver,
            $request,
        );
    }

    private function bank(?Model $subject): Bank
    {
        return $subject instanceof Bank ? $subject : throw new InvalidArgumentException('Expected a bank.');
    }
}
