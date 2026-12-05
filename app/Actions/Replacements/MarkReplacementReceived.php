<?php

declare(strict_types=1);

namespace App\Actions\Replacements;

use App\Enums\Governance\AuditEvent;
use App\Http\Portals\PortalContext;
use App\Models\ReplacementRequest;
use App\Models\User;
use App\States\Replacements\ReplacementStatus\AcceptedForInspection;
use App\States\Replacements\ReplacementStatus\Inspecting;
use App\Support\Calendar\BusinessDays;
use App\Support\Replacements\ReplacementAudit;
use App\Support\Replacements\ReplacementLifecycle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * «وصل المنتج للفرع»: the product accepted for inspection reached the branch; the inspection's 2 business days start
 * (MW-5.2 «تبدأ مهلة الفحص (يوما عمل) من وصوله»).
 */
class MarkReplacementReceived
{
    use AsAction;

    public function handle(User $actor, ReplacementRequest $request): ReplacementRequest
    {
        Gate::forUser($actor)->authorize('respond', $request);

        return DB::transaction(function () use ($actor, $request): ReplacementRequest {
            $locked = ReplacementLifecycle::lock($request);
            $before = $locked->status->getValue();
            ReplacementLifecycle::ensureIn($locked, [AcceptedForInspection::class], Inspecting::class);
            $now = now();

            ReplacementLifecycle::move($locked, Inspecting::class, [
                'received_at' => $now,
                'inspection_by' => BusinessDays::after($now, ReplacementRequest::RESPONSE_BUSINESS_DAYS),
            ]);
            ReplacementAudit::record(AuditEvent::ReplacementReceived, $actor, $locked, $before);

            return $locked;
        });
    }

    public function asController(ActionRequest $request, ReplacementRequest $replacement): RedirectResponse
    {
        [$actor] = PortalContext::merchantStaff($request);
        $this->handle($actor, $replacement);
        Inertia::flash('replacement_result', ['kind' => 'arrived', 'request' => $replacement->public_id]);

        return back();
    }
}
