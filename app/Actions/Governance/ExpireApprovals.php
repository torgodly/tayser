<?php

declare(strict_types=1);

namespace App\Actions\Governance;

use App\Data\Governance\AuditRecord;
use App\Enums\Governance\ApprovalStatus;
use App\Enums\Governance\AuditEvent;
use App\Models\ApprovalRequest;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Marks pending requests past their deadline as expired and lets the type's handler undo what
 * proposing put in motion (onExpired). Scheduled hourly; idempotent, so a re-run finds nothing new.
 */
class ExpireApprovals
{
    use AsAction;

    public string $commandSignature = 'governance:expire-approvals';

    public string $commandDescription = 'Expire maker-checker requests that waited past their deadline.';

    public function handle(): int
    {
        $expired = 0;

        ApprovalRequest::query()
            ->pending()
            ->where('expires_at', '<=', now())
            ->with('organization')
            ->chunkById(100, function ($requests) use (&$expired): void {
                foreach ($requests as $request) {
                    $expired += $this->expire($request) ? 1 : 0;
                }
            });

        return $expired;
    }

    public function asCommand(Command $command): void
    {
        $command->info("Expired {$this->handle()} approval request(s).");
    }

    private function expire(ApprovalRequest $request): bool
    {
        return DB::transaction(function () use ($request): bool {
            $updated = ApprovalRequest::query()->whereKey($request->id)->pending()->update(['status' => ApprovalStatus::Expired]);

            if ($updated === 1) {
                $request->type->handler()->onExpired($request);
                RecordAuditEntry::run(new AuditRecord(
                    event: AuditEvent::ApprovalExpired,
                    actor: null,
                    organization: $request->organization,
                    subject: $request,
                    before: ['status' => ApprovalStatus::Pending->value],
                    after: ['status' => ApprovalStatus::Expired->value],
                ));
            }

            return $updated === 1;
        });
    }
}
