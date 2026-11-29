<?php

declare(strict_types=1);

namespace App\Actions\Deductions;

use App\Data\Deductions\CollectionPage;
use App\Enums\Deductions\DeductionMethod;
use App\Enums\Deductions\DeductionResult;
use App\Models\Bank;
use App\Models\DeductionBatch;
use App\Models\Installment;
use App\Models\User;
use App\States\Plans\InstallmentStatus\MovedToEnd;
use App\States\Plans\InstallmentStatus\PendingBankConfirmation;
use App\States\Plans\InstallmentStatus\Retrying;
use App\Support\Deductions\CollectionPresenter;
use App\Support\Deductions\DeductionCalendar;
use App\Support\Deductions\InstallmentTally;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The month's failed deductions (B-5.3, B5-05): every installment of the month whose first attempt
 * failed, with the KPI tabs (failed this month, waiting for the retry day, moved to the end of the
 * plan, paid at the branch) and each installment's attempts and reasons. Retries come first.
 */
class ListFailedDeductions
{
    use AsAction;

    public function handle(User $actor, Bank $bank, CarbonImmutable $month, int $perPage = 25): CollectionPage
    {
        Gate::forUser($actor)->authorize('viewBank', [DeductionBatch::class, $bank]);
        $month = DeductionCalendar::month($month);

        $failed = Installment::query()->ofBank($bank)->whereDate('due_month', $month->toDateString())
            ->whereHas('deductionAttempts', fn (Builder $attempt) => $attempt->whereIn('result', [DeductionResult::Failed, DeductionResult::PartialAsFailed]));
        $tally = InstallmentTally::of($failed);

        $items = (clone $failed)->with(['plan.customer', 'plan.order', 'plan.merchant', 'deductionAttempts'])
            ->orderByRaw('case when status in (?, ?) then 0 else 1 end', [Retrying::$name, PendingBankConfirmation::$name])->orderBy('id')
            ->paginate(min(max($perPage, 1), 100))
            ->through(fn (Installment $installment): array => CollectionPresenter::installment($installment, true));

        return new CollectionPage([
            'month' => $month->format('Y-m'),
            'retry_date' => DeductionCalendar::retryDate($bank, $month)->toDateString(),
            'failed' => $tally->figure(),
            'second_attempt' => $tally->figure([Retrying::$name, PendingBankConfirmation::$name]),
            'moved_to_end' => $tally->figure([MovedToEnd::$name]),
            'paid_at_branch' => [
                'count' => (clone $failed)->where('deduction_method', DeductionMethod::Branch)->count(),
                'amount' => (int) (clone $failed)->where('deduction_method', DeductionMethod::Branch)->sum('amount'),
            ],
        ], $items);
    }
}
