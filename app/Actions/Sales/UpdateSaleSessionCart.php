<?php

declare(strict_types=1);

namespace App\Actions\Sales;

use App\Data\Sales\SaleLine;
use App\Enums\Orders\OrderRefusalReason;
use App\Exceptions\Orders\OrderRefusal;
use App\Http\Portals\PortalContext;
use App\Models\SaleSession;
use App\Models\User;
use App\States\Sales\SaleSessionStatus\Cart;
use App\States\Sales\SaleSessionStatus\RejectedByCustomer;
use App\Support\Sales\SaleCart;
use App\Support\Sales\SaleLines;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The seller changes the cart before sending it, or after the customer declined it (MW-1.2
 * «الزبون رفض الطلب: تعديل السلة متاح»); a declined cart returns to the seller to send again.
 */
class UpdateSaleSessionCart
{
    use AsAction;

    public function __construct(private readonly SaleCart $cart) {}

    /**
     * @param  list<SaleLine>  $lines
     */
    public function handle(User $seller, SaleSession $session, array $lines): SaleSession
    {
        Gate::forUser($seller)->authorize('manage', $session);

        return DB::transaction(function () use ($session, $lines): SaleSession {
            $locked = SaleSession::query()->with(['branch', 'merchant'])->lockForUpdate()->findOrFail($session->id);

            if (! $locked->status instanceof Cart && ! $locked->status instanceof RejectedByCustomer) {
                throw new OrderRefusal(OrderRefusalReason::SessionNotOpen);
            }

            $locked->forceFill(['cart' => $this->cart->priceLines($locked->branch, $lines), 'outcome' => null]);

            if ($locked->status instanceof RejectedByCustomer) {
                $locked->customer()->dissociate();
                $locked->status->transitionTo(Cart::class);
            }

            $locked->save();

            return $locked;
        });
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

    public function asController(ActionRequest $request, SaleSession $saleSession): RedirectResponse
    {
        [$seller, $merchant] = PortalContext::merchantStaff($request);

        /** @var list<array{variant: string, quantity: int}> $lines */
        $lines = $request->validated('lines');
        $this->handle($seller, $saleSession, SaleLines::fromInput($merchant, $lines));
        $request->session()->forget(ShowInStoreSales::CHECKS.'.'.$saleSession->public_id);

        return back();
    }
}
