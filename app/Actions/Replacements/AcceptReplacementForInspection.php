<?php

declare(strict_types=1);

namespace App\Actions\Replacements;

use App\Enums\Governance\AuditEvent;
use App\Enums\Replacements\InspectionMethod;
use App\Enums\Replacements\ReplacementMessage;
use App\Http\Portals\PortalContext;
use App\Models\ReplacementRequest;
use App\Models\User;
use App\States\Replacements\ReplacementStatus\AcceptedForInspection;
use App\States\Replacements\ReplacementStatus\NewRequest;
use App\States\Replacements\ReplacementStatus\OutOfWindow;
use App\Support\Replacements\ReplacementAudit;
use App\Support\Replacements\ReplacementLifecycle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * «قبول للفحص» (MW-5.2): the store accepts the request for inspection and says how the product reaches it (the
 * customer brings it, or the store's driver collects it). An out-of-window request accepted this way is goodwill
 * («قبول للفحص ودياً», MW-5.4). Only within the 2-business-day reply deadline; the inspection's own 2 business days
 * start when the product arrives.
 */
class AcceptReplacementForInspection
{
    use AsAction;

    public function handle(User $actor, ReplacementRequest $request, InspectionMethod $method): ReplacementRequest
    {
        Gate::forUser($actor)->authorize('respond', $request);

        return DB::transaction(function () use ($actor, $request, $method): ReplacementRequest {
            $locked = ReplacementLifecycle::lock($request);
            $before = $locked->status->getValue();
            ReplacementLifecycle::ensureIn($locked, [NewRequest::class, OutOfWindow::class], AcceptedForInspection::class);
            ReplacementLifecycle::ensureAnswerable($locked);

            ReplacementLifecycle::move($locked, AcceptedForInspection::class, [
                'inspection_method' => $method,
                'goodwill' => $locked->status instanceof OutOfWindow,
                'accepted_at' => now(),
                'accepted_by_id' => $actor->id,
            ]);

            ReplacementAudit::record(AuditEvent::ReplacementAcceptedForInspection, $actor, $locked, $before, ['inspection_method' => $method->value, 'goodwill' => $locked->goodwill]);
            NotifyReplacementCustomer::run($locked, ReplacementMessage::AcceptedForInspection, [
                'method' => (string) __('replacements.methods_sms.'.$method->value, ['branch' => $locked->branch->name], 'ar'),
            ]);

            return $locked;
        });
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return ['method' => ['required', 'string', Rule::enum(InspectionMethod::class)]];
    }

    /**
     * @return array<string, string>
     */
    public function getValidationAttributes(): array
    {
        return ['method' => __('replacements.attributes.method')];
    }

    /**
     * «كيف يصل المنتج للفحص؟»; «قبلت الطلب للفحص» opens over the list.
     */
    public function asController(ActionRequest $request, ReplacementRequest $replacement): RedirectResponse
    {
        [$actor] = PortalContext::merchantStaff($request);
        $this->handle($actor, $replacement, InspectionMethod::from($request->string('method')->toString()));
        Inertia::flash('replacement_result', ['kind' => 'accepted', 'request' => $replacement->public_id]);

        return back();
    }
}
