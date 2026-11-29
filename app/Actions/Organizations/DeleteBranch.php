<?php

declare(strict_types=1);

namespace App\Actions\Organizations;

use App\Actions\Governance\RecordAuditEntry;
use App\Contracts\Organizations\BranchOpenOrders;
use App\Data\Governance\AuditRecord;
use App\Enums\Governance\AuditEvent;
use App\Enums\Organizations\BranchStatus;
use App\Enums\Organizations\OnboardingRefusalReason;
use App\Exceptions\Organizations\OnboardingRefused;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Removes a branch added by mistake: only while it is still being set up and has no staff,
 * invitations, stock, imports or orders. A branch that has traded is closed instead, keeping its
 * history.
 */
class DeleteBranch
{
    use AsAction;

    public function __construct(private readonly BranchOpenOrders $openOrders) {}

    public function handle(User $actor, Branch $branch): void
    {
        Gate::forUser($actor)->authorize('manage', $branch);

        DB::transaction(function () use ($actor, $branch): void {
            $locked = Branch::query()->lockForUpdate()->findOrFail($branch->id);

            if (! $this->removable($locked)) {
                throw new OnboardingRefused(OnboardingRefusalReason::BranchInUse);
            }

            RecordAuditEntry::run(new AuditRecord(
                event: AuditEvent::BranchDeleted,
                actor: $actor,
                organization: $actor->organization,
                subject: null,
                before: ['branch' => $locked->public_id, 'name' => $locked->name],
            ));
            $locked->delete();
        });
    }

    private function removable(Branch $branch): bool
    {
        return $branch->status === BranchStatus::SettingUp
            && ! $branch->users()->exists()
            && ! $branch->invitations()->exists()
            && ! $branch->stocks()->exists()
            && ! $branch->productImports()->exists()
            && ! $branch->orders()->exists()
            && ! $branch->saleSessions()->exists()
            && ! $branch->drivers()->exists()
            && ! $branch->cashCollections()->exists()
            && ! $this->openOrders->hasOpenOrders($branch);
    }
}
