<?php

declare(strict_types=1);

namespace App\Actions\Activation;

use App\Enums\Activation\ActivationAlert;
use App\Enums\Activation\DocumentRequestStatus;
use App\Enums\Governance\AuditEvent;
use App\Models\ActivationRequest;
use App\Models\DocumentRequest;
use App\Notifications\Activation\ActivationRequestNotification;
use App\States\Activation\AwaitingDocument;
use App\States\Activation\UnderReview;
use App\Support\Activation\ActivationAudit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Expires requested documents past their 5-day deadline and hands each request back to its officer
 * (B-2.3 «انتهت مهلة المستند»), who closes it as incomplete or extends once. Scheduled hourly;
 * idempotent, so a re-run finds nothing new. Locks the request, then the document, in the same
 * order as uploading and extending, so they cannot deadlock (QA L2).
 */
class ExpireDocumentRequests
{
    use AsAction;

    public string $commandSignature = 'activation:expire-documents';

    public string $commandDescription = 'Expire activation documents not uploaded within their deadline.';

    public function handle(): int
    {
        $expired = 0;

        DocumentRequest::query()
            ->where('status', DocumentRequestStatus::Requested)
            ->where('due_at', '<=', now())
            ->chunkById(100, function ($documents) use (&$expired): void {
                foreach ($documents as $document) {
                    $expired += $this->expire($document) ? 1 : 0;
                }
            });

        return $expired;
    }

    public function asCommand(Command $command): void
    {
        $command->info("Expired {$this->handle()} document request(s).");
    }

    private function expire(DocumentRequest $document): bool
    {
        return DB::transaction(function () use ($document): bool {
            $request = ActivationRequest::query()->with(['bank', 'customer', 'assignedTo'])->lockForUpdate()->findOrFail($document->activation_request_id);
            $locked = $request->documentRequests()->lockForUpdate()->findOrFail($document->id);

            if ($locked->status !== DocumentRequestStatus::Requested || $locked->due_at->isFuture()) {
                return false;
            }

            $locked->forceFill(['status' => DocumentRequestStatus::Expired, 'expired_at' => now()])->save();

            if ($request->status instanceof AwaitingDocument) {
                $request->resumeDeadline();
                $request->status->transitionTo(UnderReview::class);
                ActivationAudit::record(AuditEvent::ActivationDocumentExpired, null, $request, AwaitingDocument::$name, after: ['document' => $document->public_id]);
                $request->assignedTo?->notify(ActivationRequestNotification::about(ActivationAlert::DocumentExpired, $request));
            }

            return true;
        });
    }
}
