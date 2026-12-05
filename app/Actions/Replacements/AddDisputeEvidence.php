<?php

declare(strict_types=1);

namespace App\Actions\Replacements;

use App\Enums\Governance\AuditEvent;
use App\Enums\Replacements\ReplacementRefusalReason;
use App\Exceptions\Replacements\ReplacementRefusal;
use App\Http\Portals\PortalContext;
use App\Models\ReplacementRequest;
use App\Models\User;
use App\States\Replacements\ReplacementStatus\Disputed;
use App\Support\Replacements\ReplacementAudit;
use App\Support\Replacements\ReplacementLifecycle;
use App\Support\Replacements\ReplacementPhotos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * «إرفاق صور الفحص» (MW-5.4 «اعتراض الزبون»): while Tayser's support reviews a disputed rejection, the store adds its
 * inspection photos for the review. The request stays with Tayser.
 */
class AddDisputeEvidence
{
    use AsAction;

    /**
     * @param  list<UploadedFile>  $photos
     */
    public function handle(User $actor, ReplacementRequest $request, array $photos): ReplacementRequest
    {
        Gate::forUser($actor)->authorize('respond', $request);
        ReplacementPhotos::ensureValid($photos);

        return DB::transaction(function () use ($actor, $request, $photos): ReplacementRequest {
            $locked = ReplacementLifecycle::lock($request);

            if (! $locked->status instanceof Disputed) {
                throw new ReplacementRefusal(ReplacementRefusalReason::TransitionNotAllowed, ['status' => $locked->status->label()]);
            }

            ReplacementPhotos::attach($locked, ReplacementRequest::INSPECTION_PHOTOS, $photos);
            ReplacementAudit::record(AuditEvent::ReplacementDisputeEvidenceAdded, $actor, $locked, $locked->status->getValue(), ['photos' => count($photos)]);

            return $locked;
        });
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'photos' => ['required', 'array', 'min:1', 'max:'.ReplacementRequest::MAX_PHOTOS],
            'photos.*' => ['file', 'mimetypes:'.implode(',', ReplacementRequest::PHOTO_MIME_TYPES), 'max:'.ReplacementRequest::PHOTO_MAX_KILOBYTES],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function getValidationAttributes(): array
    {
        return ['photos' => __('replacements.attributes.photos'), 'photos.*' => __('replacements.attributes.photo')];
    }

    public function asController(ActionRequest $request, ReplacementRequest $replacement): RedirectResponse
    {
        [$actor] = PortalContext::merchantStaff($request);
        $this->handle($actor, $replacement, ReplacementPhotos::from($request->file('photos')));
        Inertia::flash('replacement_result', ['kind' => 'evidence', 'request' => $replacement->public_id]);

        return back();
    }
}
