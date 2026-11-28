<?php

declare(strict_types=1);

namespace App\Actions\Activation;

use App\Enums\Activation\ActivationAlert;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\Portal;
use App\Enums\Identity\UserStatus;
use App\Models\ActivationRequest;
use App\Notifications\Activation\ActivationRequestNotification;
use App\States\Activation\Submitted;
use App\States\Activation\UnderReview;
use App\Support\Activation\ActivationAudit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Escalates requests the bank did not decide within 24 hours to the bank's managers (B2-09): the
 * request is marked escalated and stays decidable. Scheduled hourly; each request escalates once.
 */
class EscalateOverdueActivations
{
    use AsAction;

    public string $commandSignature = 'activation:escalate-overdue';

    public string $commandDescription = 'Escalate activation requests past their 24-hour decision deadline.';

    public function handle(): int
    {
        $escalated = 0;

        ActivationRequest::query()
            ->whereIn('status', [Submitted::$name, UnderReview::$name])
            ->whereNull('escalated_at')
            ->where('due_at', '<=', now())
            ->with(['bank', 'customer'])
            ->chunkById(100, function ($requests) use (&$escalated): void {
                foreach ($requests as $request) {
                    $escalated += $this->escalate($request) ? 1 : 0;
                }
            });

        return $escalated;
    }

    public function asCommand(Command $command): void
    {
        $command->info("Escalated {$this->handle()} activation request(s).");
    }

    private function escalate(ActivationRequest $request): bool
    {
        return DB::transaction(function () use ($request): bool {
            $updated = ActivationRequest::query()->whereKey($request->id)->whereNull('escalated_at')->update(['escalated_at' => now()]);

            if ($updated !== 1) {
                return false;
            }

            $managers = $request->bank->users()->where('status', UserStatus::Active)
                ->holdingStaffRole(Portal::Bank->administratorRoles())->get();
            Notification::send($managers, ActivationRequestNotification::about(ActivationAlert::Overdue, $request));
            ActivationAudit::record(AuditEvent::ActivationEscalated, null, $request, $request->status->getValue());

            return true;
        });
    }
}
