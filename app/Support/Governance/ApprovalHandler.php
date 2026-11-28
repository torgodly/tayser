<?php

declare(strict_types=1);

namespace App\Support\Governance;

use App\Models\ApprovalRequest;
use App\Models\User;
use BackedEnum;

/**
 * Everything the maker-checker engine needs to know about one approval type (ADR 0003 §1):
 * who may propose and approve it, what the current values are, whether a proposal is valid,
 * and how to apply it. Handlers delegate the change itself to an action.
 */
interface ApprovalHandler
{
    public function requestPermission(): BackedEnum;

    public function approvePermission(): BackedEnum;

    /**
     * The values the proposal would replace, stored on the request for the audit trail.
     *
     * @return array<string, mixed>
     */
    public function currentValues(ApprovalPayload $payload): array;

    /**
     * Refuses a proposal that is invalid or would change nothing.
     */
    public function validate(ApprovalPayload $payload): void;

    /**
     * Applies an approved request; runs inside the decision's transaction.
     */
    public function apply(ApprovalRequest $request, User $approver): void;
}
