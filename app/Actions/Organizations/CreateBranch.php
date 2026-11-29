<?php

declare(strict_types=1);

namespace App\Actions\Organizations;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Data\Organizations\BranchDetails;
use App\Enums\Governance\AuditEvent;
use App\Enums\Organizations\BranchStatus;
use App\Models\Branch;
use App\Models\Merchant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The owner adds a branch (MW-11.1); it starts being set up («قيد التجهيز») until it is opened.
 */
class CreateBranch
{
    use AsAction;

    public function handle(User $actor, Merchant $merchant, BranchDetails $details): Branch
    {
        Gate::forUser($actor)->authorize('create', [Branch::class, $merchant]);
        $details->validate();

        return DB::transaction(function () use ($actor, $merchant, $details): Branch {
            $branch = $merchant->branches()->create([...$details->toArray(), 'status' => BranchStatus::SettingUp]);

            RecordAuditEntry::run(new AuditRecord(
                event: AuditEvent::BranchCreated,
                actor: $actor,
                organization: $merchant,
                subject: $branch,
                after: ['name' => $branch->name, 'status' => BranchStatus::SettingUp->value],
            ));

            return $branch;
        });
    }
}
