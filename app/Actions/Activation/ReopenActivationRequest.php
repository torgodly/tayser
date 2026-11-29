<?php

declare(strict_types=1);

namespace App\Actions\Activation;

use App\Actions\Customers\NotifyCustomer;
use App\Enums\Activation\ActivationRefusalReason;
use App\Enums\Customers\CustomerMessage;
use App\Enums\Governance\AuditEvent;
use App\Exceptions\Activation\ActivationRefused;
use App\Models\ActivationRequest;
use App\Models\ApprovalRequest;
use App\Models\Customer;
use App\Models\User;
use App\States\Activation\Rejected;
use App\States\Activation\UnderReview;
use App\States\Customers\PendingActivation;
use App\Support\Activation\ActivationAudit;
use App\Support\Activation\LockedActivation;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Applies a manager-approved reopen inside the decision's transaction (B-2.4): the request returns
 * to review under the same officer with a new 24-hour deadline, and the customer is told it is
 * under review again.
 */
class ReopenActivationRequest
{
    use AsAction;

    public function handle(ActivationRequest $request, User $approver, ApprovalRequest $approval): ActivationRequest
    {
        $locked = LockedActivation::in($request, Rejected::class);
        $customer = Customer::query()->lockForUpdate()->findOrFail($locked->customer_id);

        if ($customer->bank_id !== $locked->bank_id) {
            throw new ActivationRefused(ActivationRefusalReason::CustomerChangedBank);
        }

        $locked->setRelation('customer', $customer);
        $previous = $locked->rejection_reason?->value;

        $locked->forceFill([
            'due_at' => now()->addHours(ActivationRequest::DECISION_HOURS),
            'escalated_at' => null,
            'rejection_reason' => null,
            'rejection_note' => null,
            'decided_at' => null,
            'decided_by_id' => null,
            'reopened_at' => now(),
        ])->reopenedBy()->associate($approver);
        $locked->status->transitionTo(UnderReview::class);
        $locked->customer->status->transitionTo(PendingActivation::class);

        ActivationAudit::record(AuditEvent::ActivationReopened, $approver, $locked, Rejected::$name, $approval->reason, [
            'previous_rejection_reason' => $previous,
            'approval' => $approval->public_id,
        ]);
        NotifyCustomer::run($locked->customer, CustomerMessage::UnderReview);

        return $locked;
    }
}
