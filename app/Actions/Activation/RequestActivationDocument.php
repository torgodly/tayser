<?php

declare(strict_types=1);

namespace App\Actions\Activation;

use App\Actions\Customers\NotifyCustomer;
use App\Enums\Activation\ActivationRefusalReason;
use App\Enums\Activation\DocumentRequestStatus;
use App\Enums\Activation\DocumentType;
use App\Enums\Customers\CustomerMessage;
use App\Enums\Governance\AuditEvent;
use App\Exceptions\Activation\ActivationRefused;
use App\Models\ActivationRequest;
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
 * The assigned officer asks the customer for a document (B-2.3, GS2-05): the customer has 5 days to
 * upload it in the app, and the officer's 24-hour clock stops meanwhile. "Other" needs a note.
 */
class RequestActivationDocument
{
    use AsAction;

    public function handle(User $actor, ActivationRequest $request, DocumentType $type, ?string $note = null): DocumentRequest
    {
        Gate::forUser($actor)->authorize('decide', $request);
        $note = $note === null ? null : trim($note);

        if ($type->requiresNote() && mb_strlen((string) $note) < RejectActivationRequest::MIN_NOTE_LENGTH) {
            throw new ActivationRefused(ActivationRefusalReason::NoteRequired);
        }

        return DB::transaction(function () use ($actor, $request, $type, $note): DocumentRequest {
            $locked = LockedActivation::decidableBy($actor, $request, UnderReview::class);

            $document = new DocumentRequest([
                'type' => $type,
                'note' => $note,
                'status' => DocumentRequestStatus::Requested,
                'due_at' => DocumentDeadline::daysFromNow(DocumentRequest::UPLOAD_DAYS),
            ]);
            $document->activationRequest()->associate($locked);
            $document->requestedBy()->associate($actor)->save();

            $locked->pauseDeadline();
            $locked->status->transitionTo(AwaitingDocument::class);

            ActivationAudit::record(AuditEvent::ActivationDocumentRequested, $actor, $locked, UnderReview::$name, $note, ['document' => $type->value]);
            NotifyCustomer::run($locked->customer, CustomerMessage::DocumentRequested, ['document' => fn (): string => $type->label()]);

            return $document;
        });
    }
}
