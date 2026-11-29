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
 * The owner opens or closes a branch (MW-11.1). A branch with open orders cannot be closed: they are
 * finished or moved first («لا يمكن إيقاف فرع بطلبات مفتوحة»).
 */
class ChangeBranchStatus
{
    use AsAction;

    public function __construct(private readonly BranchOpenOrders $openOrders) {}

    public function handle(User $actor, Branch $branch, BranchStatus $status): Branch
    {
        Gate::forUser($actor)->authorize('manage', $branch);

        return DB::transaction(function () use ($actor, $branch, $status): Branch {
            $locked = Branch::query()->lockForUpdate()->findOrFail($branch->id);
            $from = $locked->status;

            if ($status === BranchStatus::Inactive && $this->openOrders->hasOpenOrders($locked)) {
                throw new OnboardingRefused(OnboardingRefusalReason::BranchHasOpenOrders);
            }

            $locked->forceFill(['status' => $status])->save();

            RecordAuditEntry::run(new AuditRecord(
                event: AuditEvent::BranchStatusChanged,
                actor: $actor,
                organization: $actor->organization,
                subject: $locked,
                before: ['status' => $from->value],
                after: ['status' => $status->value],
            ));

            return $locked;
        });
    }
}
