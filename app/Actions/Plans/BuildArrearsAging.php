<?php

declare(strict_types=1);

namespace App\Actions\Plans;

use App\Models\Bank;
use App\Models\Installment;
use App\Models\InstallmentPlan;
use App\Models\Merchant;
use App\Models\User;
use App\States\Plans\InstallmentStatus\InstallmentStatus;
use App\Support\Deductions\DeductionCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Arrears and their aging (R8.3, B9 «المتأخرات»): installments whose month failed and that are
 * still owed at the end of their plan, aged in Tripoli days since the deduction day they first
 * fell due, in 1–30, 31–60, 61–90 and over-90-day buckets, for the bank's or the store's own plans.
 * Read in one grouped query.
 */
class BuildArrearsAging
{
    use AsAction;

    public const array BUCKETS = ['1_30' => 30, '31_60' => 60, '61_90' => 90, 'over_90' => PHP_INT_MAX];

    /**
     * @return array{as_of: string, total: array{count: int, amount: int}, customers: int, buckets: array<string, array{count: int, amount: int}>}
     */
    public function handle(User $actor, Bank|Merchant $organization, ?CarbonImmutable $asOf = null): array
    {
        Gate::forUser($actor)->authorize('viewArrears', [InstallmentPlan::class, $organization]);
        $today = DeductionCalendar::today($asOf);

        $arrears = Installment::query()->whereNotNull('moved_from_id')->whereIn('installments.status', InstallmentStatus::openValues())
            ->join('installment_plans', 'installment_plans.id', '=', 'installments.installment_plan_id')
            ->where($organization instanceof Bank ? 'installment_plans.bank_id' : 'installment_plans.merchant_id', $organization->id);

        $rows = (clone $arrears)->toBase()
            ->selectRaw('installment_plans.bank_id as bank_id, installments.original_due_month as due_month, count(*) as installment_count, sum(installments.amount) as total_amount')
            ->groupBy('installment_plans.bank_id', 'installments.original_due_month')->get();
        $banks = Bank::query()->whereKey($rows->pluck('bank_id')->unique()->all())->get()->keyBy('id');
        $counts = array_fill_keys(array_keys(self::BUCKETS), 0);
        $amounts = $counts;

        foreach ($rows as $row) {
            $due = DeductionCalendar::deductionDate($banks[(int) $row->bank_id], CarbonImmutable::parse((string) $row->due_month));
            $bucket = $this->bucket(max(1, (int) $due->diffInDays($today)));
            $counts[$bucket] += (int) $row->installment_count;
            $amounts[$bucket] += (int) $row->total_amount;
        }

        $buckets = array_map(fn (int $count, int $amount): array => ['count' => $count, 'amount' => $amount], $counts, $amounts);
        $buckets = array_combine(array_keys(self::BUCKETS), $buckets);

        return [
            'as_of' => $today->toDateString(),
            'total' => ['count' => array_sum($counts), 'amount' => array_sum($amounts)],
            'customers' => (clone $arrears)->distinct()->count('installment_plans.customer_id'),
            'buckets' => $buckets,
        ];
    }

    private function bucket(int $days): string
    {
        foreach (self::BUCKETS as $bucket => $upTo) {
            if ($days <= $upTo) {
                return $bucket;
            }
        }

        return 'over_90';
    }
}
