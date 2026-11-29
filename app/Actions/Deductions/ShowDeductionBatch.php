<?php

declare(strict_types=1);

namespace App\Actions\Deductions;

use App\Data\Deductions\CollectionPage;
use App\Enums\Deductions\DeductionResult;
use App\Enums\Deductions\DiscrepancyDecision;
use App\Enums\Deductions\DiscrepancyKind;
use App\Models\DeductionBatch;
use App\Models\DeductionDiscrepancy;
use App\Models\User;
use App\Support\Deductions\CollectionPresenter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * A batch's reconciliation result (B-5.2 «نتيجة المطابقة»): rows, matched, partial (recorded as
 * failed), unknown, duplicate and higher-amount rows, what the approval would record (successful
 * deductions, failures retried on the retry day, excluded rows), and a page of the discrepancies,
 * undecided first, with the decisions each allows.
 */
class ShowDeductionBatch
{
    use AsAction;

    public function handle(User $actor, DeductionBatch $batch, int $perPage = 25): CollectionPage
    {
        Gate::forUser($actor)->authorize('view', $batch);

        $results = $batch->attempts()->toBase()->selectRaw('result, count(*) as attempt_count, coalesce(sum(amount), 0) as total_amount')->whereNotNull('result')->groupBy('result')->get()->keyBy('result');
        $kinds = $batch->discrepancies()->toBase()->selectRaw('kind, count(*) as discrepancy_count')->groupBy('kind')->pluck('discrepancy_count', 'kind');
        $figure = fn (DeductionResult ...$values): array => [
            'count' => (int) collect($values)->sum(fn (DeductionResult $value): int => (int) ($results->get($value->value)->attempt_count ?? 0)),
            'amount' => (int) collect($values)->sum(fn (DeductionResult $value): int => (int) ($results->get($value->value)->total_amount ?? 0)),
        ];

        $items = $batch->discrepancies()->with(['attempt.installment.plan.customer'])
            ->orderByRaw('case when decision is null then 0 else 1 end')->orderBy('row_number')
            ->paginate(min(max($perPage, 1), 100))
            ->through(fn (DeductionDiscrepancy $discrepancy): array => CollectionPresenter::discrepancy($discrepancy));

        return new CollectionPage([
            'batch' => CollectionPresenter::batch($batch->loadCount(['discrepancies as undecided_discrepancies_count' => fn (Builder $query) => $query->whereNull('decision')])),
            'rows' => $batch->expected_count,
            'succeeded' => $figure(DeductionResult::Success),
            'failed' => $figure(DeductionResult::Failed, DeductionResult::PartialAsFailed),
            'without_result' => $batch->attempts()->whereNull('result')->count(),
            'discrepancies' => collect(DiscrepancyKind::cases())->mapWithKeys(fn (DiscrepancyKind $kind): array => [$kind->value => (int) ($kinds[$kind->value] ?? 0)])->all(),
            'excluded' => $batch->discrepancies()->where('decision', DiscrepancyDecision::Exclude)->count(),
        ], $items);
    }
}
