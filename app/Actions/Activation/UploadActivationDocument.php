<?php

declare(strict_types=1);

namespace App\Actions\Activation;

use App\Enums\Activation\ActivationAlert;
use App\Enums\Activation\ActivationRefusalReason;
use App\Enums\Activation\DocumentRequestStatus;
use App\Enums\Governance\AuditEvent;
use App\Exceptions\Activation\ActivationRefused;
use App\Models\ActivationRequest;
use App\Models\Customer;
use App\Models\DocumentRequest;
use App\Notifications\Activation\ActivationRequestNotification;
use App\States\Activation\AwaitingDocument;
use App\States\Activation\UnderReview;
use App\Support\Activation\ActivationAudit;
use App\Support\Activation\LockedActivation;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Customer step (GS2-05): the customer uploads the requested document before its deadline. The file
 * goes to the private disk, the request is matched again and returns to the officer at once, and
 * the 24-hour clock resumes (B-2.3 «وصل المستند»).
 */
class UploadActivationDocument
{
    use AsAction;

    public const array ALLOWED_MIMES = ['application/pdf', 'image/jpeg', 'image/png'];

    public const int MAX_BYTES = 10 * 1024 * 1024;

    public const string DISK = 'local';

    public function handle(Customer $customer, DocumentRequest $document, UploadedFile $file): DocumentRequest
    {
        $request = $document->activationRequest;

        if ($request->customer_id !== $customer->id) {
            throw new AuthorizationException;
        }

        if (! $file->isValid() || ! in_array($file->getMimeType(), self::ALLOWED_MIMES, true) || $file->getSize() > self::MAX_BYTES) {
            throw new ActivationRefused(ActivationRefusalReason::InvalidDocument);
        }

        return DB::transaction(function () use ($request, $document, $file): DocumentRequest {
            $locked = LockedActivation::in($request, AwaitingDocument::class);
            $lockedDocument = $locked->documentRequests()->lockForUpdate()->findOrFail($document->id);

            if ($lockedDocument->status !== DocumentRequestStatus::Requested || ! $lockedDocument->due_at->isFuture()) {
                throw new ActivationRefused(ActivationRefusalReason::WrongStep);
            }

            $this->store($lockedDocument, $locked, $file);
            RematchActivationRequest::run($locked, $locked->submission());
            $locked->resumeDeadline();
            $locked->status->transitionTo(UnderReview::class);

            ActivationAudit::record(AuditEvent::ActivationDocumentUploaded, null, $locked, AwaitingDocument::$name, after: ['document' => $lockedDocument->type->value]);
            $locked->assignedTo?->notify(ActivationRequestNotification::about(ActivationAlert::DocumentUploaded, $locked));

            return $lockedDocument;
        });
    }

    private function store(DocumentRequest $document, ActivationRequest $request, UploadedFile $file): void
    {
        $path = $file->store("activation-documents/{$request->public_id}", self::DISK);

        $document->forceFill([
            'status' => DocumentRequestStatus::Uploaded,
            'file_disk' => self::DISK,
            'file_path' => $path === false ? null : $path,
            'file_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'file_mime' => $file->getMimeType(),
            'file_size' => $file->getSize(),
            'uploaded_at' => now(),
        ])->save();
    }
}
