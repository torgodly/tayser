<?php

declare(strict_types=1);

namespace App\Support\Governance;

use App\Enums\Governance\ApprovalAbility;
use App\Models\ApprovalRequest;
use App\Models\Bank;
use App\Models\Merchant;
use App\Models\TayserOrganization;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Everything the maker-checker engine needs to know about one approval type (ADR 0003 §1,
 * ADR 0005 §3). Handlers are adapters: the change itself is an action called from apply().
 * The subject is the record the change is about (a merchant for its rate, none for platform
 * settings); the payload may carry amounts, so who may decide can depend on them.
 */
interface ApprovalHandler
{
    /**
     * @param  array<string, mixed>  $stored
     */
    public function payloadFrom(array $stored): ApprovalPayload;

    /**
     * Whether the actor may propose (Request) or decide (Decide) this change on this subject.
     * Same-person checks and organization visibility are the engine's job, not the handler's.
     */
    public function authorize(ApprovalAbility $ability, User $actor, ?Model $subject, ApprovalPayload $payload): bool;

    /**
     * The organization whose staff decide the request; it may differ from the requester's and
     * the subject's (a merchant's change decided by Tayser).
     */
    public function approverOrganization(User $requester, ?Model $subject): Merchant|Bank|TayserOrganization;

    /**
     * The values the proposal would replace, stored on the request for the audit trail.
     *
     * @return array<string, mixed>
     */
    public function currentValues(ApprovalPayload $payload, ?Model $subject): array;

    /**
     * Refuses a proposal that is invalid for this subject or would change nothing.
     */
    public function validate(ApprovalPayload $payload, ?Model $subject): void;

    /**
     * Applies an approved request; runs inside the decision's transaction.
     */
    public function apply(ApprovalRequest $request, User $approver): void;

    /**
     * Undoes whatever proposing put in motion once the request is rejected; runs inside the
     * decision's transaction. Most proposals change nothing until applied (IgnoresClosedProposals).
     */
    public function onRejected(ApprovalRequest $request, User $decider): void;

    /**
     * The same when the requester withdraws the request; runs inside the cancellation's transaction.
     */
    public function onCancelled(ApprovalRequest $request, User $requester): void;

    /**
     * The same when the request expires unanswered; runs inside the expiry's transaction.
     */
    public function onExpired(ApprovalRequest $request): void;
}
