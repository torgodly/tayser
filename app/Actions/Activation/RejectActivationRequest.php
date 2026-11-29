<?php

declare(strict_types=1);

namespace App\Actions\Activation;

use App\Actions\Customers\NotifyCustomer;
use App\Enums\Activation\ActivationRefusalReason;
use App\Enums\Activation\ActivationRejectionReason;
use App\Enums\Customers\CustomerMessage;
use App\Enums\Governance\AuditEvent;
use App\Exceptions\Activation\ActivationRefused;
use App\Models\ActivationRequest;
use App\Models\User;
use App\States\Activation\Rejected;
use App\States\Activation\UnderReview;
use App\States\Customers\Rejected as CustomerRejected;
use App\Support\Activation\ActivationAudit;
use App\Support\Activation\LockedActivation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The assigned officer rejects a request with a specific reason that reaches the customer (B2-05,
 * GS2-07); "other" needs a written note. The customer may correct their data and apply again, and
 * a manager may reopen the request within 7 days.
 */
class RejectActivationRequest
{
    use AsAction;

    public const int MIN_NOTE_LENGTH = 5;

    public function handle(User $actor, ActivationRequest $request, ActivationRejectionReason $reason, ?string $note = null): ActivationRequest
    {
        Gate::forUser($actor)->authorize('decide', $request);
        $note = $note === null ? null : trim($note);

        if ($reason->requiresNote() && mb_strlen((string) $note) < self::MIN_NOTE_LENGTH) {
            throw new ActivationRefused(ActivationRefusalReason::NoteRequired);
        }

        return DB::transaction(function () use ($actor, $request, $reason, $note): ActivationRequest {
            $locked = LockedActivation::decidableBy($actor, $request, UnderReview::class);
            $locked->forceFill(['rejection_reason' => $reason, 'rejection_note' => $note, 'decided_at' => now()])
                ->decidedBy()->associate($actor);
            $locked->status->transitionTo(Rejected::class);
            $locked->customer->status->transitionTo(CustomerRejected::class);

            ActivationAudit::record(AuditEvent::ActivationRejected, $actor, $locked, UnderReview::$name, $note, ['rejection_reason' => $reason->value]);
            NotifyCustomer::run($locked->customer, CustomerMessage::Rejected, ['reason' => $note ?? fn (): string => $reason->label()]);

            return $locked;
        });
    }
}
