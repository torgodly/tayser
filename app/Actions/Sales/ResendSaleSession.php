<?php

declare(strict_types=1);

namespace App\Actions\Sales;

use App\Data\Sales\SaleSessionCheck;
use App\Enums\Orders\OrderRefusalReason;
use App\Exceptions\Orders\OrderRefusal;
use App\Http\Portals\PortalContext;
use App\Models\SaleSession;
use App\Models\User;
use App\States\Sales\SaleSessionStatus\Expired;
use App\Support\Sales\SaleLines;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * «إعادة إرسال الطلب» after the customer let the 30 minutes pass (MW-1.2 «انتهت مهلة التأكيد»): a new sale at
 * today's prices with the same cart, linked again to the same phone. The expired sale stays closed.
 */
class ResendSaleSession
{
    use AsAction;

    /**
     * @return array{session: SaleSession, check: SaleSessionCheck}
     */
    public function handle(User $seller, SaleSession $expired): array
    {
        Gate::forUser($seller)->authorize('manage', $expired);

        if (! $expired->status instanceof Expired || $expired->customer_phone === null) {
            throw new OrderRefusal(OrderRefusalReason::SessionNotOpen);
        }

        $expired->loadMissing('branch');
        $session = StartSaleSession::run($seller, $expired->branch, SaleLines::ofSession($expired));

        return ['session' => $session, 'check' => LinkSaleSessionCustomer::run($seller, $session, $expired->customer_phone)];
    }

    public function asController(ActionRequest $request, SaleSession $saleSession): RedirectResponse
    {
        $resent = $this->handle(PortalContext::staff($request), $saleSession);
        $request->session()->put(ShowInStoreSales::CHECKS.'.'.$resent['session']->public_id, $resent['check']->figures());

        return to_route('merchant.sales.new', ['session' => $resent['session']->public_id]);
    }
}
