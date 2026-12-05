<?php

declare(strict_types=1);

namespace App\Actions\Replacements;

use App\Enums\Governance\AuditEvent;
use App\Enums\Replacements\ArbitrationDecision;
use App\Enums\Replacements\ReplacementMessage;
use App\Enums\Replacements\ReplacementNotice;
use App\Models\ReplacementRequest;
use App\Models\User;
use App\States\Replacements\ReplacementStatus\AcceptedForInspection;
use App\States\Replacements\ReplacementStatus\Disputed;
use App\States\Replacements\ReplacementStatus\Escalated;
use App\States\Replacements\ReplacementStatus\Inspecting;
use App\States\Replacements\ReplacementStatus\Rejected;
use App\States\Replacements\ReplacementStatus\ReplacementStatus;
use App\Support\Replacements\ReplacementAudit;
use App\Support\Replacements\ReplacementLifecycle;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Tayser's support rules on a disputed or escalated request (A-5.2, GS10-02); the decision is final. «Replace» sends
 * it back to the store, which must replace within 3 days and can no longer refuse: a disputed one returns to
 * inspection, an escalated one to «accepted for inspection». «Uphold» closes it as rejected. The admin screen is a
 * later phase; this is its contract.
 */
class ArbitrateReplacement
{
    use AsAction;

    public function handle(User $actor, ReplacementRequest $request, ArbitrationDecision $decision, ?string $note = null): ReplacementRequest
    {
        Gate::forUser($actor)->authorize('arbitrate', $request);

        return DB::transaction(function () use ($actor, $request, $decision, $note): ReplacementRequest {
            $locked = ReplacementLifecycle::lock($request);
            $before = $locked->status->getValue();
            $to = $this->target($locked, $decision);
            ReplacementLifecycle::ensureIn($locked, [Disputed::class, Escalated::class], $to);
            $now = now();

            ReplacementLifecycle::move($locked, $to, [
                'arbitration_decision' => $decision,
                'arbitration_note' => $note === null || trim($note) === '' ? null : mb_substr(trim($note), 0, 1000),
                'arbitrated_at' => $now,
                'arbitrated_by_id' => $actor->id,
                'replace_by' => $decision === ArbitrationDecision::Replace ? $now->copy()->addDays(ReplacementRequest::ARBITRATED_REPLACE_DAYS) : null,
                'dispute_by' => null,
                'closed_at' => $decision === ArbitrationDecision::Replace ? null : $now,
            ]);

            ReplacementAudit::record(AuditEvent::ReplacementArbitrated, $actor, $locked, $before, ['arbitration_decision' => $decision->value], $note);
            NotifyReplacementTeam::run($locked, ReplacementNotice::Arbitrated);
            NotifyReplacementCustomer::run($locked, ReplacementMessage::Arbitrated, ['decision' => $decision->label('ar')]);

            return $locked;
        });
    }

    /**
     * @return class-string<ReplacementStatus>
     */
    private function target(ReplacementRequest $request, ArbitrationDecision $decision): string
    {
        if ($decision === ArbitrationDecision::UpholdRejection) {
            return Rejected::class;
        }

        return $request->status instanceof Escalated ? AcceptedForInspection::class : Inspecting::class;
    }
}
