<?php

declare(strict_types=1);

namespace App\Actions\Organizations;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Data\Organizations\BranchDetails;
use App\Enums\Governance\AuditEvent;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Saves a branch's name, address, working hours, after-hours auto-reply, acceptance mode and response
 * hours (MW-11.1, MW-11.3). A new acceptance mode applies from the next order; orders already waiting
 * keep theirs («الطلبات المعلّقة الآن تبقى يدوية»), which the Orders domain reads at order time.
 */
class UpdateBranch
{
    use AsAction;

    public function handle(User $actor, Branch $branch, BranchDetails $details): Branch
    {
        Gate::forUser($actor)->authorize('update', $branch);
        $details->validate();

        return DB::transaction(function () use ($actor, $branch, $details): Branch {
            $locked = Branch::query()->lockForUpdate()->findOrFail($branch->id);
            $attributes = $details->toArray();
            $before = array_intersect_key($locked->only(array_keys($attributes)), $attributes);
            $locked->fill($attributes)->save();

            RecordAuditEntry::run(new AuditRecord(
                event: AuditEvent::BranchUpdated,
                actor: $actor,
                organization: $actor->organization,
                subject: $locked,
                before: $before,
                after: $locked->only(array_keys($attributes)),
            ));

            return $locked;
        });
    }
}
