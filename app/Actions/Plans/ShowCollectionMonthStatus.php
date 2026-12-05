<?php

declare(strict_types=1);

namespace App\Actions\Plans;

use App\Data\Plans\InstallmentListFilter;
use App\Models\Bank;
use App\Models\DeductionAttempt;
use App\Models\DeductionBatch;
use App\Models\Installment;
use App\Models\InstallmentPlan;
use App\Models\Merchant;
use App\Models\User;
use App\States\Deductions\DeductionBatchStatus;
use App\States\Plans\InstallmentStatus\PendingBankConfirmation;
use App\Support\Deductions\DeductionCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Where the bank's results of the store's month stand (MW-6.0 «بيانات غير محدّثة», MW-6.4 «بانتظار نتيجة المصرف»):
 * whether a bank's integration failed while the month is still open (GS7-05, the results shown are the last saved,
 * with the moment of the last recorded result), and, per manual bank, the installments waiting for the bank to record
 * its results, with the day they are expected: the file's day plus the 3 working days the bank has (Friday and
 * Saturday are the weekend). Branch-bound staff see their branch only.
 */
class ShowCollectionMonthStatus
{
    use AsAction;

    public const int RESULT_WORKING_DAYS = 3;

    /**
     * @return array{stale: array{last_updated_at: string|null}|null, awaiting: list<array{bank: string, count: int, amount: int, expected_by: string|null}>}
     */
    public function handle(User $actor, Merchant $merchant, CarbonImmutable $month): array
    {
        Gate::forUser($actor)->authorize('viewMerchant', [InstallmentPlan::class, $merchant]);
        $month = DeductionCalendar::month($month);
        $installments = Installment::query()->ofMerchantMonth($merchant, new InstallmentListFilter($month), $actor->branch_id);
        $bankIds = InstallmentPlan::query()->whereBelongsTo($merchant)->distinct()->pluck('bank_id');
        $openBatches = DeductionBatch::query()->whereIn('bank_id', $bankIds)->whereDate('month', $month->toDateString())
            ->whereIn('status', DeductionBatchStatus::unsettledValues());

        return [
            'stale' => (clone $openBatches)->whereNotNull('integration_down_at')->exists() ? ['last_updated_at' => $this->lastResult($installments)] : null,
            'awaiting' => $this->awaiting($installments, $openBatches),
        ];
    }

    /**
     * @param  Builder<Installment>  $installments
     */
    private function lastResult(Builder $installments): ?string
    {
        $last = DeductionAttempt::query()->whereIn('installment_id', (clone $installments)->select('id'))->max('resulted_at');

        return $last === null ? null : CarbonImmutable::parse((string) $last)->toIso8601String();
    }

    /**
     * @param  Builder<Installment>  $installments
     * @param  Builder<DeductionBatch>  $openBatches
     * @return list<array{bank: string, count: int, amount: int, expected_by: string|null}>
     */
    private function awaiting(Builder $installments, Builder $openBatches): array
    {
        $pending = (clone $installments)->whereState('status', PendingBankConfirmation::class)->with('plan.bank')->get()
            ->groupBy(fn (Installment $installment): int => $installment->plan->bank_id);

        return array_values($pending->map(function ($ofBank) use ($openBatches): array {
            /** @var Bank $bank */
            $bank = $ofBank->first()?->plan->bank;
            $sentAt = (clone $openBatches)->where('bank_id', $bank->id)->max('exported_at');

            return [
                'bank' => $bank->name,
                'count' => $ofBank->count(),
                'amount' => (int) $ofBank->sum('amount'),
                'expected_by' => $sentAt === null ? null : self::afterWorkingDays(DeductionCalendar::today(CarbonImmutable::parse((string) $sentAt)), self::RESULT_WORKING_DAYS)->toDateString(),
            ];
        })->all());
    }

    private static function afterWorkingDays(CarbonImmutable $day, int $days): CarbonImmutable
    {
        while ($days > 0) {
            $day = $day->addDay();
            $days -= $day->isFriday() || $day->isSaturday() ? 0 : 1;
        }

        return $day;
    }
}
