<?php

declare(strict_types=1);

namespace App\Actions\LimitIncrease;

use App\Actions\Customers\NotifyCustomer;
use App\Enums\Governance\AuditEvent;
use App\Enums\LimitIncrease\LimitIncreaseAlert;
use App\Enums\LimitIncrease\LimitIncreaseMessage;
use App\Enums\LimitIncrease\LimitIncreaseRefusalReason;
use App\Enums\LimitIncrease\LimitIncreaseRejectionReason;
use App\Exceptions\LimitIncrease\LimitIncreaseRefused;
use App\Models\LimitIncreaseRequest;
use App\Models\User;
use App\States\LimitIncrease\Rejected;
use App\Support\LimitIncrease\LimitIncreaseAudit;
use App\Support\LimitIncrease\LimitIncreaseNotifier;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Records the bank's rejection on a request the caller locked at a bank step, inside the caller's
 * transaction (B4-04, GS4-07): the customer is texted the reason, the store hears a generic one
 * with the earliest date for a new request, 30 days later. «سبب آخر» needs a note.
 */
class CloseRejectedLimitIncrease
{
    use AsAction;

    public function handle(LimitIncreaseRequest $request, User $decider, LimitIncreaseRejectionReason $reason, ?string $note = null): LimitIncreaseRequest
    {
        $note = $note === null || trim($note) === '' ? null : trim($note);

        if ($reason->requiresNote() && $note === null) {
            throw new LimitIncreaseRefused(LimitIncreaseRefusalReason::NoteRequired);
        }

        $from = $request->status->getValue();
        $request->forceFill([
            'rejection_reason' => $reason,
            'rejection_note' => $note,
            'decided_at' => now(),
            'closed_at' => now(),
            'next_allowed_at' => now()->addDays(LimitIncreaseRequest::RETRY_AFTER_DAYS),
        ])->decidedBy()->associate($decider);
        $request->status->transitionTo(Rejected::class);

        LimitIncreaseAudit::record(AuditEvent::LimitIncreaseRejected, $decider, $request, $request->bank, $from, $note, ['rejection_reason' => $reason->value]);
        NotifyCustomer::run($request->customer, LimitIncreaseMessage::Rejected, [
            'store' => $request->merchant->displayName(),
            'reason' => fn (): string => $reason->label(),
        ]);
        LimitIncreaseNotifier::merchant($request, LimitIncreaseAlert::Rejected);

        return $request;
    }
}
