<?php

declare(strict_types=1);

namespace App\Support\Plans;

use App\Contracts\Customers\CommittedObligations;
use App\Models\Customer;
use App\States\Plans\InstallmentPlanStatus\Active;
use App\States\Plans\InstallmentStatus\InstallmentStatus;
use App\Support\Money\Lyd;
use Illuminate\Support\Facades\DB;

/**
 * The monthly installments a customer owes on active plans (docs/domain.md §8.1): for each plan,
 * its largest installment still to collect, because the last one absorbs the rounding (ADR 0002 §5)
 * and the order's capacity hold was taken the same way. A completed plan, or one whose installments
 * are all collected, commits nothing (GS14-01).
 */
final class ActivePlanObligations implements CommittedObligations
{
    public function monthlyTotal(Customer $customer): Lyd
    {
        $perPlan = DB::table('installments')
            ->join('installment_plans', 'installment_plans.id', '=', 'installments.installment_plan_id')
            ->where('installment_plans.customer_id', $customer->id)
            ->where('installment_plans.status', Active::$name)
            ->whereIn('installments.status', InstallmentStatus::openValues())
            ->groupBy('installments.installment_plan_id')
            ->selectRaw('max(installments.amount) as monthly_amount');

        return Lyd::ofDirham((int) DB::query()->fromSub($perPlan, 'plan_obligations')->sum('monthly_amount'));
    }
}
