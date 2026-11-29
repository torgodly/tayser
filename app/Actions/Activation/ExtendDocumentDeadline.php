<?php

declare(strict_types=1);

namespace App\Actions\Activation;

use App\Actions\Customers\NotifyCustomer;
use App\Enums\Activation\ActivationRefusalReason;
use App\Enums\Activation\DocumentRequestStatus;
use App\Enums\Customers\CustomerMessage;
use App\Enums\Governance\AuditEvent;
use App\Exceptions\Activation\ActivationRefused;
use App\Models\DocumentRequest;
use App\Models\User;
use App\States\Activation\AwaitingDocument;
use App\States\Activation\UnderReview;
use App\Support\Activation\ActivationAudit;
use App\Support\Activation\DocumentDeadline;
use App\Support\Activation\LockedActivation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * After a document's deadline passed, the assigned officer gives the customer 2 more days, once per
 * document (B-2.3 «تمديد المهلة يومين»); the alternative is rejecting the request as incomplete.
 */
class ExtendDocumentDeadline
{
    use AsAction;

    public function handle(User $actor, DocumentRequest $document): DocumentRequest
    {
        Gate::forUser($actor)->authorize('decide', $document->activationRequest);

        return DB::transaction(function () use ($actor, $document): DocumentRequest {
            $request = LockedActivation::decidableBy($actor, $document->activationRequest, UnderReview::class);
            $locked = $request->documentRequests()->lockForUpdate()->findOrFail($document->id);

            if ($locked->wasExtended()) {
                throw new ActivationRefused(ActivationRefusalReason::DocumentAlreadyExtended);
            }

            if ($locked->status !== DocumentRequestStatus::Expired) {
                throw new ActivationRefused(ActivationRefusalReason::WrongStep);
            }

            $locked->forceFill([
                'status' => DocumentRequestStatus::Requested,
                'due_at' => DocumentDeadline::daysFromNow(DocumentRequest::EXTENSION_DAYS),
                'extended_at' => now(),
                'expired_at' => null,
            ])->save();
            $request->pauseDeadline();
            $request->status->transitionTo(AwaitingDocument::class);

            ActivationAudit::record(AuditEvent::ActivationDocumentExtended, $actor, $request, UnderReview::$name, after: ['due_at' => $locked->due_at->toIso8601String()]);
            NotifyCustomer::run($request->customer, CustomerMessage::DocumentRequested, ['document' => fn (): string => $locked->type->label()]);

            return $locked;
        });
    }
}
