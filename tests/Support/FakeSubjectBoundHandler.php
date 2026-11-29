<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Enums\Governance\ApprovalAbility;
use App\Enums\Identity\Permissions\AdminPermission;
use App\Enums\Identity\Permissions\MerchantPermission;
use App\Exceptions\Governance\ProposalChangesNothing;
use App\Models\ApprovalRequest;
use App\Models\Bank;
use App\Models\Merchant;
use App\Models\TayserOrganization;
use App\Models\User;
use App\Support\Governance\ApprovalHandler;
use App\Support\Governance\ApprovalPayload;
use App\Support\Governance\Handlers\IgnoresClosedProposals;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * Test handler for the engine's general cases: a subject-bound change proposed by the merchant's
 * owner, decided by Tayser (another organization), where large amounts need a stronger approver.
 */
final class FakeSubjectBoundHandler implements ApprovalHandler
{
    use IgnoresClosedProposals;

    public const int SMALL_LIMIT = 1000;

    /** @var list<array{string, Model|null}> */
    public array $seen = [];

    public function payloadFrom(array $stored): ApprovalPayload
    {
        return FakeAmountChange::fromArray($stored);
    }

    public function authorize(ApprovalAbility $ability, User $actor, ?Model $subject, ApprovalPayload $payload): bool
    {
        if (! $subject instanceof Merchant || ! $payload instanceof FakeAmountChange) {
            return false;
        }

        if ($ability === ApprovalAbility::Request) {
            return $actor->belongsToOrganization($subject) && $actor->hasPermissionTo(MerchantPermission::TransferAccountManage);
        }

        return $actor->hasPermissionTo($payload->amount <= self::SMALL_LIMIT ? AdminPermission::FinanceManage : AdminPermission::MerchantsRateApprove);
    }

    public function approverOrganization(User $requester, ?Model $subject): Merchant|Bank|TayserOrganization
    {
        return TayserOrganization::current();
    }

    public function currentValues(ApprovalPayload $payload, ?Model $subject): array
    {
        $this->seen[] = ['currentValues', $subject];

        return ['amount' => $this->merchant($subject)->rate_bps];
    }

    public function validate(ApprovalPayload $payload, ?Model $subject): void
    {
        $this->seen[] = ['validate', $subject];

        if ($payload instanceof FakeAmountChange && $payload->amount === $this->merchant($subject)->rate_bps) {
            throw new ProposalChangesNothing;
        }
    }

    public function apply(ApprovalRequest $request, User $approver): void
    {
        $change = $request->proposedChange();
        $merchant = $this->merchant($request->subject);

        $merchant->forceFill(['rate_bps' => $change instanceof FakeAmountChange ? $change->amount : $merchant->rate_bps])->save();
    }

    private function merchant(?Model $subject): Merchant
    {
        return $subject instanceof Merchant ? $subject : throw new InvalidArgumentException('Expected a merchant.');
    }
}
