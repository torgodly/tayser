<?php

declare(strict_types=1);

namespace App\Actions\Replacements;

use App\Enums\Governance\AuditEvent;
use App\Enums\Replacements\ReplacementMessage;
use App\Enums\Replacements\ReplacementRefusalReason;
use App\Enums\Replacements\ReplacementRejectionReason;
use App\Exceptions\Replacements\ReplacementRefusal;
use App\Http\Portals\PortalContext;
use App\Models\ReplacementRequest;
use App\Models\User;
use App\States\Replacements\ReplacementStatus\AcceptedForInspection;
use App\States\Replacements\ReplacementStatus\Inspecting;
use App\States\Replacements\ReplacementStatus\NewRequest;
use App\States\Replacements\ReplacementStatus\OutOfWindow;
use App\States\Replacements\ReplacementStatus\Rejected;
use App\Support\Replacements\ReplacementAudit;
use App\Support\Replacements\ReplacementLifecycle;
use App\Support\Replacements\ReplacementPhotos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * «رفض الطلب» / «لا يوجد عيب · رفض» (MW-5.2 «تأكيد الرفض»): the store refuses the replacement with a reason from the
 * list; after an inspection the customer is sent the inspection photos, so a rejection for no defect, misuse or an
 * altered product needs them. The product goes back as it is, and the customer may dispute the rejection with Tayser's
 * support within 48 hours. An out-of-window request may instead be referred to the agent's warranty
 * («توجيه لضمان الوكيل»), which closes it without a dispute. Once Tayser ruled for a replacement, it cannot be refused.
 */
class RejectReplacement
{
    use AsAction;

    public const int MIN_NOTE_LENGTH = 5;

    /**
     * @param  list<UploadedFile>  $photos
     */
    public function handle(User $actor, ReplacementRequest $request, ReplacementRejectionReason $reason, ?string $note = null, array $photos = []): ReplacementRequest
    {
        Gate::forUser($actor)->authorize('respond', $request);
        $note = $note === null || trim($note) === '' ? null : trim($note);

        if ($reason->requiresNote() && mb_strlen((string) $note) < self::MIN_NOTE_LENGTH) {
            throw new ReplacementRefusal(ReplacementRefusalReason::NoteRequired);
        }

        if ($photos !== []) {
            ReplacementPhotos::ensureValid($photos);
        }

        return DB::transaction(function () use ($actor, $request, $reason, $note, $photos): ReplacementRequest {
            $locked = ReplacementLifecycle::lock($request);
            $before = $locked->status->getValue();
            $this->ensureAllowed($locked, $reason, $photos);
            ReplacementPhotos::attach($locked, ReplacementRequest::INSPECTION_PHOTOS, $photos);
            $now = now();

            ReplacementLifecycle::move($locked, Rejected::class, [
                'rejection_reason' => $reason, 'rejection_note' => $note, 'decided_at' => $now, 'decided_by_id' => $actor->id,
                'received_at' => $locked->status->inInspection() ? ($locked->received_at ?? $now) : $locked->received_at,
                'dispute_by' => $reason->disputable() ? $now->copy()->addHours(ReplacementRequest::DISPUTE_HOURS) : null,
                'closed_at' => $now,
            ]);

            ReplacementAudit::record(AuditEvent::ReplacementRejected, $actor, $locked, $before, ['rejection_reason' => $reason->value], $note ?? $reason->value);
            NotifyReplacementCustomer::run($locked, ReplacementMessage::Rejected, ['reason' => $reason->label('ar')]);

            return $locked;
        });
    }

    /**
     * @param  list<UploadedFile>  $photos
     */
    private function ensureAllowed(ReplacementRequest $request, ReplacementRejectionReason $reason, array $photos): void
    {
        ReplacementLifecycle::ensureIn($request, [NewRequest::class, OutOfWindow::class, AcceptedForInspection::class, Inspecting::class], Rejected::class);
        ReplacementLifecycle::ensureAnswerable($request);

        $allowed = $request->status instanceof OutOfWindow ? [...ReplacementRejectionReason::merchantChoices(), ReplacementRejectionReason::AgentWarranty] : ReplacementRejectionReason::merchantChoices();

        if (! in_array($reason, $allowed, true)) {
            throw new ReplacementRefusal(ReplacementRefusalReason::ReasonNotAllowed);
        }

        if ($request->arbitration_decision !== null) {
            throw new ReplacementRefusal(ReplacementRefusalReason::RejectionNotAllowed);
        }

        $inspected = $request->status->inInspection();

        if ($inspected && $reason->needsInspectionPhotos() && $photos === [] && $request->getMedia(ReplacementRequest::INSPECTION_PHOTOS)->isEmpty()) {
            throw new ReplacementRefusal(ReplacementRefusalReason::InspectionPhotosRequired);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', Rule::enum(ReplacementRejectionReason::class)],
            'note' => ['nullable', 'string', 'max:500'],
            'photos' => ['nullable', 'array', 'max:'.ReplacementRequest::MAX_PHOTOS],
            'photos.*' => ['file', 'mimetypes:'.implode(',', ReplacementRequest::PHOTO_MIME_TYPES), 'max:'.ReplacementRequest::PHOTO_MAX_KILOBYTES],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function getValidationAttributes(): array
    {
        return [
            'reason' => __('replacements.attributes.reason'),
            'note' => __('replacements.attributes.note'),
            'photos' => __('replacements.attributes.photos'),
            'photos.*' => __('replacements.attributes.photo'),
        ];
    }

    /**
     * «رفض الاستبدال» (or «توجيه لضمان الوكيل»); the panel closes over the list.
     */
    public function asController(ActionRequest $request, ReplacementRequest $replacement): RedirectResponse
    {
        [$actor] = PortalContext::merchantStaff($request);
        $note = $request->validated('note');
        $reason = ReplacementRejectionReason::from($request->string('reason')->toString());
        $this->handle($actor, $replacement, $reason, is_string($note) ? $note : null, ReplacementPhotos::from($request->file('photos')));
        Inertia::flash('replacement_result', ['kind' => $reason === ReplacementRejectionReason::AgentWarranty ? 'warranty' : 'rejected', 'request' => $replacement->public_id]);

        return back();
    }
}
