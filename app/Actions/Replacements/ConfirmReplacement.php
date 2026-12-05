<?php

declare(strict_types=1);

namespace App\Actions\Replacements;

use App\Enums\Governance\AuditEvent;
use App\Enums\Replacements\ReplacementMessage;
use App\Enums\Replacements\ReplacementRefusalReason;
use App\Exceptions\Replacements\ReplacementRefusal;
use App\Http\Portals\PortalContext;
use App\Models\Branch;
use App\Models\ReplacementRequest;
use App\Models\User;
use App\States\Replacements\ReplacementStatus\AcceptedForInspection;
use App\States\Replacements\ReplacementStatus\Inspecting;
use App\States\Replacements\ReplacementStatus\NoReplacement;
use App\States\Replacements\ReplacementStatus\ReplacementReady;
use App\Support\Replacements\ReplacementAudit;
use App\Support\Replacements\ReplacementCode;
use App\Support\Replacements\ReplacementLifecycle;
use App\Support\Replacements\ReplacementStock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * «العيب مؤكد · استبدال» → «تأكيد الاستبدال» (MW-5.3): the defect is confirmed and one new piece of the same product
 * is reserved from the branch's stock, or from another branch of the store («تحويل البديل من فرع الظهرة», MW-5.4);
 * the customer gets a code to collect it. The installment does not change and the defective piece stays with the
 * store for its supplier. With no piece in that branch the store is refused and may pick another branch or order it.
 */
class ConfirmReplacement
{
    use AsAction;

    public function handle(User $actor, ReplacementRequest $request, ?Branch $from = null): ReplacementRequest
    {
        Gate::forUser($actor)->authorize('respond', $request);

        return DB::transaction(function () use ($actor, $request, $from): ReplacementRequest {
            $locked = ReplacementLifecycle::lock($request);
            $before = $locked->status->getValue();
            ReplacementLifecycle::ensureIn($locked, [AcceptedForInspection::class, Inspecting::class, NoReplacement::class], ReplacementReady::class);
            $branch = $from ?? $locked->branch;
            $reference = ReplacementStock::reserve($locked, $branch);
            ReplacementCode::issue($locked);
            $now = now();

            ReplacementLifecycle::move($locked, ReplacementReady::class, [
                'received_at' => $locked->received_at ?? $now,
                'decided_at' => $locked->decided_at ?? $now,
                'decided_by_id' => $locked->decided_by_id ?? $actor->id,
                'replacement_branch_id' => $branch->id,
                'stock_reference' => $reference,
                'replacement_ready_at' => $now,
            ]);
            $locked->setRelation('replacementBranch', $branch);

            ReplacementAudit::record(AuditEvent::ReplacementReserved, $actor, $locked, $before, ['branch' => $branch->public_id]);
            NotifyReplacementCustomer::run($locked, ReplacementMessage::ReplacementReady, ['branch' => $branch->name]);

            return $locked;
        });
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return ['branch' => ['nullable', 'string', 'max:26']];
    }

    /**
     * «تأكيد الاستبدال»; «البديل جاهز» opens on the panel.
     */
    public function asController(ActionRequest $request, ReplacementRequest $replacement): RedirectResponse
    {
        [$actor, $merchant] = PortalContext::merchantStaff($request);
        $branch = null;

        if ($request->filled('branch')) {
            $branch = $merchant->branches()->where('public_id', $request->string('branch')->toString())->first()
                ?? throw new ReplacementRefusal(ReplacementRefusalReason::BranchNotEligible);
        }

        $this->handle($actor, $replacement, $branch);
        Inertia::flash('replacement_result', ['kind' => 'ready', 'request' => $replacement->public_id]);

        return back();
    }
}
