<?php

declare(strict_types=1);

namespace App\Actions\Replacements;

use App\Enums\Governance\AuditEvent;
use App\Enums\Replacements\ReplacementMessage;
use App\Http\Portals\PortalContext;
use App\Models\ReplacementRequest;
use App\Models\User;
use App\States\Replacements\ReplacementStatus\AcceptedForInspection;
use App\States\Replacements\ReplacementStatus\Inspecting;
use App\States\Replacements\ReplacementStatus\NoReplacement;
use App\Support\Replacements\ReplacementAudit;
use App\Support\Replacements\ReplacementLifecycle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * «طلبه من المورد» (MW-5.4 «لا يتوفر بديل»): the defect is confirmed but no branch has the product; the store orders
 * it from its supplier (usually within 5 days) and the customer is told. There is still no refund: once the piece
 * arrives the store confirms the replacement from stock.
 */
class MarkNoReplacement
{
    use AsAction;

    public function handle(User $actor, ReplacementRequest $request): ReplacementRequest
    {
        Gate::forUser($actor)->authorize('respond', $request);

        return DB::transaction(function () use ($actor, $request): ReplacementRequest {
            $locked = ReplacementLifecycle::lock($request);
            $before = $locked->status->getValue();
            ReplacementLifecycle::ensureIn($locked, [AcceptedForInspection::class, Inspecting::class], NoReplacement::class);
            $now = now();

            ReplacementLifecycle::move($locked, NoReplacement::class, [
                'received_at' => $locked->received_at ?? $now,
                'decided_at' => $now,
                'decided_by_id' => $actor->id,
                'supplier_ordered_at' => $now,
            ]);

            ReplacementAudit::record(AuditEvent::ReplacementAwaitingSupplier, $actor, $locked, $before);
            NotifyReplacementCustomer::run($locked, ReplacementMessage::NoReplacementYet);

            return $locked;
        });
    }

    public function asController(ActionRequest $request, ReplacementRequest $replacement): RedirectResponse
    {
        [$actor] = PortalContext::merchantStaff($request);
        $this->handle($actor, $replacement);
        Inertia::flash('replacement_result', ['kind' => 'supplier', 'request' => $replacement->public_id]);

        return back();
    }
}
