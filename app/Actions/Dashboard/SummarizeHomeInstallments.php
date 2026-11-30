<?php

declare(strict_types=1);

namespace App\Actions\Dashboard;

use App\Models\Branch;
use App\Models\Installment;
use App\Models\InstallmentPlan;
use App\Models\Merchant;
use App\Models\User;
use App\States\Plans\InstallmentStatus\Failed;
use App\States\Plans\InstallmentStatus\MovedToEnd;
use App\States\Plans\InstallmentStatus\Retrying;
use App\Support\Deductions\DeductionCalendar;
use App\Support\Deductions\InstallmentTally;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The home's installment figures for this month (MW-1.0 4103:40202): «أقساط هذا الشهر» (every installment due, with
 * the count) and «قسط لم يُخصم» (those whose first attempt failed: waiting for the second, or failed it too), with
 * the first one's customer and order. Branch-bound staff see their branch; the owner the branch they picked, or all.
 */
class SummarizeHomeInstallments
{
    use AsAction;

    /**
     * @return array{expected: array{count: int, amount: int}, not_deducted: array{count: int, first: string|null}}
     */
    public function handle(User $actor, Merchant $merchant, ?Branch $branch = null): array
    {
        Gate::forUser($actor)->authorize('viewHomeSummary', [InstallmentPlan::class, $merchant]);
        $branchId = $actor->branch_id ?? $branch?->id;
        $month = DeductionCalendar::month(CarbonImmutable::now(DeductionCalendar::timezone()));

        $ofMonth = Installment::query()->whereDate('due_month', $month->toDateString())
            ->whereHas('plan', fn (Builder $plan) => $plan->whereBelongsTo($merchant)
                ->when($branchId !== null, fn (Builder $scoped) => $scoped->whereHas('order', fn (Builder $order) => $order->where('branch_id', $branchId))));
        $notDeducted = (clone $ofMonth)->whereIn('status', [Retrying::$name, Failed::$name, MovedToEnd::$name]);
        $first = (clone $notDeducted)->with(['plan.customer', 'plan.order'])->orderBy('id')->first();

        return [
            'expected' => InstallmentTally::of($ofMonth)->figure(),
            'not_deducted' => [
                'count' => (clone $notDeducted)->count(),
                'first' => $first === null ? null : $first->plan->customer->shopperDisplayName().' · '.$first->plan->order->reference,
            ],
        ];
    }
}
