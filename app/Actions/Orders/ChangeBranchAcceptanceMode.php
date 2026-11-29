<?php

declare(strict_types=1);

namespace App\Actions\Orders;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Enums\Governance\AuditEvent;
use App\Enums\Organizations\BranchAcceptanceMode;
use App\Models\Branch;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Switches a branch between manual acceptance with a deadline and automatic acceptance
 * (MW-11.3, GS5-07). It applies from the next order: orders waiting now stay manual
 * («يبدأ من الطلب التالي. الطلبات المعلّقة الآن تبقى يدوية»). Audited.
 */
class ChangeBranchAcceptanceMode
{
    use AsAction;

    public function handle(User $actor, Branch $branch, BranchAcceptanceMode $mode): Branch
    {
        Gate::forUser($actor)->authorize('configureAcceptance', [Order::class, $branch]);

        return DB::transaction(function () use ($actor, $branch, $mode): Branch {
            $locked = Branch::query()->with('merchant')->lockForUpdate()->findOrFail($branch->id);
            $before = $locked->acceptance_mode;

            if ($before === $mode) {
                return $locked;
            }

            $locked->forceFill(['acceptance_mode' => $mode])->save();
            RecordAuditEntry::run(new AuditRecord(
                event: AuditEvent::BranchAcceptanceModeChanged,
                actor: $actor,
                organization: $locked->merchant,
                subject: $locked,
                before: ['acceptance_mode' => $before->value],
                after: ['acceptance_mode' => $mode->value],
            ));

            return $locked;
        });
    }
}
