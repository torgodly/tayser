<?php

declare(strict_types=1);

namespace App\Actions\Sales;

use App\Data\Sales\SaleLine;
use App\Http\Portals\PortalContext;
use App\Models\Branch;
use App\Models\SaleSession;
use App\Models\User;
use App\Support\Sales\SaleCart;
use App\Support\Sales\SaleLines;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * A seller starts an in-store sale at their branch (MW-1.2 «بيع جديد», GS4-01/02): the cart holds
 * items of the store that customers can buy on installments and that are in stock at the branch,
 * at today's customer price. Nothing is reserved yet.
 */
class StartSaleSession
{
    use AsAction;

    public function __construct(private readonly SaleCart $cart) {}

    /**
     * @param  list<SaleLine>  $lines
     */
    public function handle(User $seller, Branch $branch, array $lines): SaleSession
    {
        Gate::forUser($seller)->authorize('create', [SaleSession::class, $branch]);

        $session = new SaleSession(['cart' => $this->cart->priceLines($branch, $lines)]);
        $session->merchant()->associate($branch->merchant_id);
        $session->branch()->associate($branch);
        $session->seller()->associate($seller)->save();

        return $session;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'lines' => ['required', 'array', 'min:1', 'max:20'],
            'lines.*.variant' => ['required', 'string', 'max:26'],
            'lines.*.quantity' => ['required', 'integer', 'min:1', 'max:20'],
        ];
    }

    public function asController(ActionRequest $request): RedirectResponse
    {
        [$seller, $merchant] = PortalContext::merchantStaff($request);
        $seller->loadMissing('branch');
        $branch = $seller->branch ?? $merchant->branches()->where('public_id', $request->string('branch')->toString())->firstOrFail();

        /** @var list<array{variant: string, quantity: int}> $lines */
        $lines = $request->validated('lines');
        $session = $this->handle($seller, $branch, SaleLines::fromInput($merchant, $lines));

        return to_route('merchant.sales.new', array_filter([
            'session' => $session->public_id,
            'branch' => $seller->branch_id === null ? $branch->public_id : null,
        ]));
    }
}
