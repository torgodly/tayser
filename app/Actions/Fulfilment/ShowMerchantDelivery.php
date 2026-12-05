<?php

declare(strict_types=1);

namespace App\Actions\Fulfilment;

use App\Data\Fulfilment\DeliveryBoard;
use App\Data\Fulfilment\DeliveryBoardFilter;
use App\Enums\Fulfilment\DeliveryBoardTab;
use App\Enums\Fulfilment\DriverStatus;
use App\Enums\Identity\Permissions\MerchantPermission as Can;
use App\Enums\Organizations\BranchStatus;
use App\Http\Portals\PortalContext;
use App\Models\Branch;
use App\Models\Delivery;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\User;
use App\Support\Fulfilment\DeliveryBoardFilters;
use App\Support\Orders\MerchantOrderPresenter;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The «التسليم» page (MW-4.0): the KPI cards that double as tabs (deferred, with skeletons), search, the branch
 * (owner), pickup or delivery and period filters, and a page of orders to hand over or settle. `?order=` opens the
 * order's delivery panel (MW-4.1 – MW-4.3) with the drivers it can be assigned to.
 */
class ShowMerchantDelivery
{
    use AsAction;

    public const int PER_PAGE = 10;

    /**
     * @return array<string, mixed>
     */
    public function handle(User $actor, Merchant $merchant, DeliveryBoardFilter $filter): array
    {
        $board = ShowDeliveryBoard::run($actor, $merchant, $filter);
        $branch = $actor->branch ?? $filter->branch;

        return [
            'can' => [
                'drivers' => $actor->hasPermissionTo(Can::DriversManage),
            ],
            'filters' => [
                'tab' => $filter->tab?->value,
                'search' => $filter->search,
                'branch' => $filter->branch?->public_id,
                'fulfilment' => $filter->fulfilment?->value,
                'from' => $filter->from?->toDateString(),
                'to' => $filter->to?->toDateString(),
            ],
            'branch' => $branch === null ? null : ['name' => $branch->name],
            'active_drivers' => $merchant->drivers()->where('status', DriverStatus::Active)
                ->when($branch !== null, fn ($drivers) => $drivers->whereBelongsTo($branch))->count(),
            'branches' => $merchant->branches()->where('status', BranchStatus::Active)->orderBy('id')->get()
                ->map(fn (Branch $each): array => ['public_id' => $each->public_id, 'name' => $each->name])->values()->all(),
            'orders' => [
                'data' => array_values($board->rows->items()),
                'meta' => ['current_page' => $board->rows->currentPage(), 'last_page' => $board->rows->lastPage(), 'per_page' => $board->rows->perPage(), 'total' => $board->rows->total()],
            ],
        ];
    }

    public function authorize(ActionRequest $request): bool
    {
        $user = $request->user();

        return $user instanceof User && $user->hasPermissionTo(Can::FulfilmentHandover);
    }

    public function asController(ActionRequest $request): Response
    {
        [$actor, $merchant] = PortalContext::merchantStaff($request);
        $actor->loadMissing('branch');
        $filter = DeliveryBoardFilters::fromRequest($request, $actor, $merchant, self::PER_PAGE);

        return Inertia::render('merchant/delivery', [
            ...$this->handle($actor, $merchant, $filter),
            'counts' => Inertia::defer(fn (): array => self::counts(ShowDeliveryBoard::run($actor, $merchant, new DeliveryBoardFilter(branch: $filter->branch, perPage: 1)))),
            'delivery' => fn (): ?array => $this->delivery($request, $actor, $merchant),
        ]);
    }

    /**
     * @return array<string, int|string>
     */
    private static function counts(DeliveryBoard $board): array
    {
        return [
            ...$board->counts,
            'failed_today' => $board->failedToday,
            'cash_with_drivers_amount' => $board->cashWithDriversAmount,
            'refreshed_at' => now()->toIso8601String(),
        ];
    }

    /**
     * The panel of `?order=`: the delivery details, the order's lines as Product Cards and, while it waits for a
     * driver or is assigned, the active drivers of its branch with what they carry now.
     *
     * @return array<string, mixed>|null
     */
    private function delivery(ActionRequest $request, User $actor, Merchant $merchant): ?array
    {
        $publicId = $request->query('order');

        if (! is_string($publicId)) {
            return null;
        }

        $order = Order::query()->whereBelongsTo($merchant)->where('public_id', $publicId)->firstOrFail();
        $details = ShowDeliveryDetails::run($actor, $order);
        $order->load(['items.variant.product.category', 'items.variant.product.media']);
        $assignable = in_array($details['tab'], [DeliveryBoardTab::AwaitingDriver->value, DeliveryBoardTab::Assigned->value], true)
            && Gate::forUser($actor)->allows('fulfil', [Delivery::class, $order]);

        return [
            ...$details,
            'items' => MerchantOrderPresenter::items($order),
            'drivers' => $assignable ? ListAssignableDrivers::run($actor, $order) : [],
        ];
    }
}
