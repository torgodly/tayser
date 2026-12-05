<?php

declare(strict_types=1);

namespace App\Actions\Fulfilment;

use App\Data\Fulfilment\DriverListFilter;
use App\Enums\Identity\Permissions\MerchantPermission as Can;
use App\Enums\Organizations\BranchStatus;
use App\Http\Portals\PortalContext;
use App\Models\Branch;
use App\Models\Driver;
use App\Models\Merchant;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The «السائقون» page (MW-4.4): the store's driver registry for organisation only (no driver app): the KPI cards
 * (active and suspended double as filters), search by name or phone, the branch (owner) and a page of drivers with
 * what they carry today. `?driver=` opens the driver's panel with their orders today and the cash to settle.
 */
class ShowMerchantDrivers
{
    use AsAction;

    public const int PER_PAGE = 10;

    /**
     * @return array<string, mixed>
     */
    public function handle(User $actor, Merchant $merchant, DriverListFilter $filter): array
    {
        $board = ListDrivers::run($actor, $merchant, $filter);
        $branch = $actor->branch ?? $filter->branch;

        return [
            'filters' => [
                'status' => $filter->status?->value,
                'search' => $filter->search,
                'branch' => $filter->branch?->public_id,
            ],
            'branch' => $branch === null ? null : ['public_id' => $branch->public_id, 'name' => $branch->name],
            'branches' => $merchant->branches()->where('status', BranchStatus::Active)
                ->when($actor->branch_id !== null, fn ($branches) => $branches->whereKey($actor->branch_id))
                ->orderBy('id')->get()->map(fn (Branch $each): array => ['public_id' => $each->public_id, 'name' => $each->name])->values()->all(),
            'counts' => [
                'active' => $board->active,
                'with_orders' => $board->withOrders,
                'suspended' => $board->suspended,
                'cash_in_custody_amount' => $board->cashInCustodyAmount,
            ],
            'drivers' => [
                'data' => array_values($board->rows->items()),
                'meta' => ['current_page' => $board->rows->currentPage(), 'last_page' => $board->rows->lastPage(), 'per_page' => $board->rows->perPage(), 'total' => $board->rows->total()],
            ],
        ];
    }

    public function authorize(ActionRequest $request): bool
    {
        $user = $request->user();

        return $user instanceof User && $user->hasPermissionTo(Can::DriversManage);
    }

    public function asController(ActionRequest $request): Response
    {
        [$actor, $merchant] = PortalContext::merchantStaff($request);
        $actor->loadMissing('branch');
        $filter = DriverListFilter::fromRequest($request, $actor, $merchant, self::PER_PAGE);

        return Inertia::render('merchant/drivers', [
            ...$this->handle($actor, $merchant, $filter),
            'driver' => fn (): ?array => $this->driver($request, $merchant, $actor),
        ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function driver(ActionRequest $request, Merchant $merchant, User $actor): ?array
    {
        $publicId = $request->query('driver');

        if (! is_string($publicId)) {
            return null;
        }

        return ShowDriver::run($actor, Driver::query()->whereBelongsTo($merchant)->where('public_id', $publicId)->firstOrFail());
    }
}
