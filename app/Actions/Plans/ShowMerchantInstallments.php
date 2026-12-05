<?php

declare(strict_types=1);

namespace App\Actions\Plans;

use App\Data\Plans\InstallmentListFilter;
use App\Enums\Identity\Permissions\MerchantPermission as Can;
use App\Enums\Organizations\BranchStatus;
use App\Http\Portals\PortalContext;
use App\Models\Branch;
use App\Models\Installment;
use App\Models\Merchant;
use App\Models\User;
use App\Support\Deductions\DeductionCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Inertia\Inertia;
use Inertia\Response;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The «الأقساط» page (MW-6.0): the month in collection (the latest one the bank has started deducting, else this
 * month) and the day the bank transfers it, the KPI cards that double as tabs, search, the owner's branch, «الاستلام»
 * and the month, and a page of installments, deferred together behind the page's skeleton, with whether the bank's
 * results are stale or still awaited (MW-6.4). `?installment=` opens the customer's plan (MW-6.2).
 */
class ShowMerchantInstallments
{
    use AsAction;

    public const int PER_PAGE = 10;

    /**
     * @return array<string, mixed>
     */
    public function handle(User $actor, Merchant $merchant, InstallmentListFilter $filter): array
    {
        $month = DeductionCalendar::month($filter->month);
        $first = Installment::query()->ofMerchant($merchant)->whereDate('due_month', $month->toDateString())->with('plan.bank')->orderBy('id')->first();
        $branch = $actor->branch ?? $filter->branch;

        return [
            'can' => ['transfers' => $actor->hasPermissionTo(Can::FinanceView)],
            'filters' => [
                'month' => $month->format('Y-m'),
                'tab' => $filter->tab,
                'search' => $filter->search,
                'branch' => $filter->branch?->public_id,
                'fulfilment' => $filter->fulfilment?->value,
            ],
            'month' => [
                'value' => $month->format('Y-m'),
                'transfer_on' => $first === null ? null : DeductionCalendar::transferDate($first->plan->bank, $month)->toDateString(),
            ],
            'months' => $this->months($merchant, $month),
            'branch' => $branch === null ? null : ['public_id' => $branch->public_id, 'name' => $branch->name],
            'branches' => $merchant->branches()->where('status', BranchStatus::Active)->orderBy('id')->get()
                ->map(fn (Branch $each): array => ['public_id' => $each->public_id, 'name' => $each->name])->values()->all(),
        ];
    }

    public function authorize(ActionRequest $request): bool
    {
        $user = $request->user();

        return $user instanceof User && $user->hasPermissionTo(Can::InstallmentsView);
    }

    public function asController(ActionRequest $request): Response
    {
        [$actor, $merchant] = PortalContext::merchantStaff($request);
        $actor->loadMissing('branch');
        $filter = InstallmentListFilter::fromRequest($request, $actor, $merchant, FindCollectionMonth::run($merchant), self::PER_PAGE);

        return Inertia::render('merchant/installments', [
            ...$this->handle($actor, $merchant, $filter),
            'installments' => Inertia::defer(fn (): array => $this->installments($actor, $merchant, $filter)),
            'plan' => fn (): ?array => $this->plan($request, $actor, $merchant),
        ]);
    }

    /**
     * The months the period chip offers: every month with installments up to this one, newest first (at most 12).
     *
     * @return list<string>
     */
    private function months(Merchant $merchant, CarbonImmutable $shown): array
    {
        $until = DeductionCalendar::monthOf(now())->max($shown);

        return array_values(Installment::query()->ofMerchant($merchant)->whereDate('due_month', '<=', $until->toDateString())
            ->distinct()->orderByDesc('due_month')->limit(12)->pluck('due_month')
            ->map(fn (mixed $month): string => CarbonImmutable::parse((string) $month)->format('Y-m'))->unique()->all());
    }

    /**
     * @return array<string, mixed>
     */
    private function installments(User $actor, Merchant $merchant, InstallmentListFilter $filter): array
    {
        $page = ListMerchantInstallments::run($actor, $merchant, $filter);
        $rows = $page->items;

        return [
            'summary' => $page->summary,
            'status' => ShowCollectionMonthStatus::run($actor, $merchant, $filter->month),
            'data' => array_values($rows->items()),
            'meta' => ['current_page' => $rows->currentPage(), 'last_page' => $rows->lastPage(), 'per_page' => $rows->perPage(), 'total' => $rows->total()],
        ];
    }

    /**
     * The plan of `?installment=` (MW-6.2), focused on that installment; another store's installment is a 404 and
     * another branch's plan too (ShowInstallmentPlan).
     *
     * @return array<string, mixed>|null
     */
    private function plan(ActionRequest $request, User $actor, Merchant $merchant): ?array
    {
        $publicId = $request->query('installment');

        if (! is_string($publicId)) {
            return null;
        }

        $installment = Installment::query()->where('public_id', $publicId)
            ->whereHas('plan', fn (Builder $plan) => $plan->whereBelongsTo($merchant))->with('plan')->firstOrFail();

        return [...ShowInstallmentPlan::run($actor, $installment->plan), 'focus' => $installment->public_id];
    }
}
