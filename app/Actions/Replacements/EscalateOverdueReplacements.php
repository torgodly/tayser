<?php

declare(strict_types=1);

namespace App\Actions\Replacements;

use App\Enums\Governance\AuditEvent;
use App\Enums\Replacements\EscalationReason;
use App\Enums\Replacements\ReplacementMessage;
use App\Enums\Replacements\ReplacementNotice;
use App\Models\ReplacementRequest;
use App\States\Replacements\ReplacementStatus\Escalated;
use App\Support\Replacements\ReplacementAudit;
use App\Support\Replacements\ReplacementLifecycle;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Hands requests the store did not answer within 2 business days to Tayser's support (MW-5.4 «انتهت المهلة»,
 * GS10-02): the store and the customer are told, and the store can only read the request from then on. Scheduled
 * every 15 minutes; idempotent, since an escalated request no longer waits for a reply.
 */
class EscalateOverdueReplacements
{
    use AsAction;

    public string $commandSignature = 'replacements:escalate-overdue';

    public string $commandDescription = 'Escalate replacement requests not answered within 2 business days.';

    public function handle(): int
    {
        $escalated = 0;

        ReplacementRequest::query()
            ->whereIn('status', ['new', 'out_of_window'])
            ->where('respond_by', '<', now())
            ->chunkById(100, function ($requests) use (&$escalated): void {
                foreach ($requests as $request) {
                    $escalated += $this->escalate($request) ? 1 : 0;
                }
            });

        return $escalated;
    }

    public function asCommand(Command $command): void
    {
        $command->info("Escalated {$this->handle()} replacement request(s).");
    }

    private function escalate(ReplacementRequest $request): bool
    {
        return DB::transaction(function () use ($request): bool {
            $locked = ReplacementLifecycle::lock($request);

            if (! $locked->status->awaitsReply() || $locked->respond_by->isFuture()) {
                return false;
            }

            $before = $locked->status->getValue();
            ReplacementLifecycle::move($locked, Escalated::class, ['escalated_at' => now(), 'escalation_reason' => EscalationReason::NoResponse]);
            ReplacementAudit::record(AuditEvent::ReplacementEscalated, null, $locked, $before, ['escalation_reason' => EscalationReason::NoResponse->value]);
            NotifyReplacementTeam::run($locked, ReplacementNotice::Escalated);
            NotifyReplacementCustomer::run($locked, ReplacementMessage::Escalated);

            return true;
        });
    }
}
