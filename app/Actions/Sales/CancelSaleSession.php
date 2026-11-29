<?php

declare(strict_types=1);

namespace App\Actions\Sales;

use App\Actions\Orders\NotifyOrderCustomer;
use App\Enums\Orders\OrderMessage;
use App\Enums\Orders\OrderRefusalReason;
use App\Enums\Sales\SaleSessionOutcome;
use App\Exceptions\Orders\OrderRefusal;
use App\Http\Portals\PortalContext;
use App\Models\SaleSession;
use App\Models\User;
use App\States\Sales\SaleSessionStatus\AwaitingCustomer;
use App\States\Sales\SaleSessionStatus\Cancelled;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The seller cancels the sale before the customer confirms (MW-1.2 «إلغاء طلب سالم؟»): a customer
 * who already received the cart is told in their app; nothing was reserved. It cannot be undone.
 */
class CancelSaleSession
{
    use AsAction;

    public function handle(User $seller, SaleSession $session): SaleSession
    {
        Gate::forUser($seller)->authorize('manage', $session);

        return DB::transaction(function () use ($session): SaleSession {
            $locked = SaleSession::query()->with(['merchant', 'customer'])->lockForUpdate()->findOrFail($session->id);

            if (! $locked->status->isOpen()) {
                throw new OrderRefusal(OrderRefusalReason::SessionNotOpen);
            }

            $wasSent = $locked->status instanceof AwaitingCustomer;
            $locked->forceFill(['outcome' => SaleSessionOutcome::Cancelled, 'closed_at' => now(), 'confirm_by' => null]);
            $locked->status->transitionTo(Cancelled::class);

            if ($wasSent && $locked->customer !== null) {
                NotifyOrderCustomer::run($locked->customer->phone, OrderMessage::SaleCancelled, ['store' => $locked->merchant->displayName()]);
            }

            return $locked;
        });
    }

    public function asController(ActionRequest $request, SaleSession $saleSession): RedirectResponse
    {
        $this->handle(PortalContext::staff($request), $saleSession);

        return to_route('merchant.sales.new')->with('status', 'sale_cancelled');
    }
}
