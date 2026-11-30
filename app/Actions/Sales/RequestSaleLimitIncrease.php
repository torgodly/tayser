<?php

declare(strict_types=1);

namespace App\Actions\Sales;

use App\Actions\LimitIncrease\RequestLimitIncrease;
use App\Data\LimitIncrease\LimitIncreaseSubmission;
use App\Enums\LimitIncrease\LimitIncreaseReason;
use App\Enums\Orders\OrderRefusalReason;
use App\Enums\Sales\SaleSessionOutcome;
use App\Exceptions\Orders\OrderRefusal;
use App\Http\Portals\PortalContext;
use App\Models\LimitIncreaseRequest;
use App\Models\SaleSession;
use App\Models\User;
use App\States\Sales\SaleSessionStatus\Cart;
use App\Support\Money\Lyd;
use App\Support\Sales\SaleLinking;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * «اطلب رفع حد للزبون» on an over-limit sale (MW-1.2 4113:19198 → MW-8.1): asks the customer's bank, through
 * RequestLimitIncrease, to raise their monthly limit by the sale's monthly difference (rounded up to the
 * next 0.01 د.ل, as requests are made), with «القسط أعلى من المتاح» as the reason and the sale as its source. The cart stays with
 * the seller until the decision. Every refusal of the LimitIncrease rules reaches the seller as its own message.
 */
class RequestSaleLimitIncrease
{
    use AsAction;

    public function __construct(private SaleLinking $linking) {}

    public function handle(User $seller, SaleSession $session): LimitIncreaseRequest
    {
        Gate::forUser($seller)->authorize('manage', $session);
        $session->loadMissing(['customer.bank', 'merchant']);
        $customer = $session->customer;

        if (! $session->status instanceof Cart || $session->outcome !== SaleSessionOutcome::OverLimit || $customer === null) {
            throw new OrderRefusal(OrderRefusalReason::SessionNotOpen);
        }

        $difference = $this->linking->check($session, $customer)->difference ?? Lyd::zero();
        $increase = Lyd::ofDirham((int) (ceil(max($difference->dirham(), 10) / 10) * 10));

        return RequestLimitIncrease::run($seller, new LimitIncreaseSubmission(
            customer: $customer,
            requestedIncrease: $increase,
            reason: LimitIncreaseReason::InstallmentAboveAvailable,
            source: $session,
            shortfall: $increase,
        ));
    }

    public function asController(ActionRequest $request, SaleSession $saleSession): RedirectResponse
    {
        $this->handle(PortalContext::staff($request), $saleSession);

        return to_route('merchant.sales.new', ['session' => $saleSession->public_id])->with('status', 'limit_increase_requested');
    }
}
