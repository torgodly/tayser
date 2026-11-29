<?php

declare(strict_types=1);

namespace App\Actions\Deductions;

use App\Data\Deductions\CollectionPage;
use App\Models\Bank;
use App\Models\DeductionBatch;
use App\Models\Installment;
use App\Models\User;
use App\States\Plans\InstallmentStatus\Due;
use App\States\Plans\InstallmentStatus\Failed;
use App\States\Plans\InstallmentStatus\InstallmentStatus;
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
 * The bank's monthly deduction screen (B-5.0, B5-01): the month's deduction and retry days, the
 * KPI tabs (required, succeeded, in progress, failed), the month's batches with their method, and
 * a page of the month's installments with their status and how each was deducted. Shows whether
 * the automatic link is down (B5-08). Tayser may watch it.
 */
class ShowDeductionDashboard
{
    use AsAction;

    public function handle(User $actor, Bank $bank, CarbonImmutable $month, int $perPage = 25): CollectionPage
    {
        Gate::forUser($actor)->authorize('viewBank', [DeductionBatch::class, $bank]);
        $month = DeductionCalendar::month($month);

        $ofMonth = Installment::query()->ofBank($bank)->whereDate('due_month', $month->toDateString());
        $tally = InstallmentTally::of($ofMonth);
        $batches = $bank->deductionBatches()->whereDate('month', $month->toDateString())->withCount(['discrepancies as undecided_discrepancies_count' => fn (Builder $query) => $query->whereNull('decision')])->orderBy('attempt_no')->get();

        $items = (clone $ofMonth)->with(['plan.customer', 'plan.order', 'plan.merchant', 'deductionAttempts'])->orderBy('id')
            ->paginate(min(max($perPage, 1), 100))
            ->through(fn (Installment $installment): array => CollectionPresenter::installment($installment, true));

        return new CollectionPage([
            'month' => $month->format('Y-m'),
            'deduction_date' => DeductionCalendar::deductionDate($bank, $month)->toDateString(),
            'retry_date' => DeductionCalendar::retryDate($bank, $month)->toDateString(),
            'required' => $tally->figure(),
            'succeeded' => $tally->figure(InstallmentStatus::collectedValues()),
            'in_progress' => $tally->figure([Due::$name, PendingBankConfirmation::$name]),
            'failed' => $tally->figure([Retrying::$name, Failed::$name, MovedToEnd::$name]),
            'integration_down' => $batches->contains(fn (DeductionBatch $batch): bool => $batch->integration_down_at !== null),
            'batches' => $batches->map(fn (DeductionBatch $batch): array => CollectionPresenter::batch($batch))->all(),
            'closed' => $bank->monthCloses()->whereDate('month', $month->toDateString())->exists(),
        ], $items);
    }
}
