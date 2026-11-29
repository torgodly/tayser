<?php

declare(strict_types=1);

namespace App\Support\Governance\Handlers;

use App\Actions\Activation\ReopenActivationRequest;
use App\Data\Activation\ActivationReopen;
use App\Enums\Activation\ActivationRefusalReason;
use App\Enums\Governance\ApprovalAbility;
use App\Enums\Identity\Permissions\BankPermission;
use App\Exceptions\Activation\ActivationRefused;
use App\Models\ActivationRequest;
use App\Models\ApprovalRequest;
use App\Models\Bank;
use App\Models\User;
use App\States\Activation\Rejected;
use App\Support\Governance\ApprovalHandler;
use App\Support\Governance\ApprovalPayload;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * Reopening a rejected activation (ADR 0003 §1, B-2.4): an activation officer of the bank proposes
 * it, typically after a late document, and only a bank manager may approve it, within 7 days of the
 * rejection. The approval sends the request back to review with a new 24-hour deadline.
 */
final readonly class ActivationReopenHandler implements ApprovalHandler
{
    use IgnoresClosedProposals;

    public function payloadFrom(array $stored): ApprovalPayload
    {
        return ActivationReopen::fromArray($stored);
    }

    public function authorize(ApprovalAbility $ability, User $actor, ?Model $subject, ApprovalPayload $payload): bool
    {
        if (! $subject instanceof ActivationRequest || ! $payload instanceof ActivationReopen || ! $actor->belongsToOrganization($subject->bank)) {
            return false;
        }

        return $actor->hasPermissionTo($ability === ApprovalAbility::Request ? BankPermission::ActivationsReview : BankPermission::ActivationsReopen);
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
            'rejection_reason' => $request->rejection_reason?->value,
            'decided_at' => $request->decided_at?->toIso8601String(),
        ];
    }

    public function validate(ApprovalPayload $payload, ?Model $subject): void
    {
        $request = $this->request($subject);

        if (! $request->status instanceof Rejected) {
            throw new ActivationRefused(ActivationRefusalReason::WrongStep);
        }

        if ($request->decided_at === null || $request->decided_at->addDays(ActivationRequest::REOPEN_WINDOW_DAYS)->isPast()) {
            throw new ActivationRefused(ActivationRefusalReason::ReopenWindowClosed);
        }

        if ($request->customer->activationRequests()->open()->exists()) {
            throw new ActivationRefused(ActivationRefusalReason::RequestAlreadyOpen);
        }

        if ($request->customer->bank_id !== $request->bank_id) {
            throw new ActivationRefused(ActivationRefusalReason::CustomerChangedBank);
        }
    }

    public function apply(ApprovalRequest $request, User $approver): void
    {
        $this->validate($request->proposedChange(), $request->subject);

        ReopenActivationRequest::run($this->request($request->subject), $approver, $request);
    }

    private function request(?Model $subject): ActivationRequest
    {
        return $subject instanceof ActivationRequest ? $subject : throw new InvalidArgumentException('Expected an activation request.');
    }
}
