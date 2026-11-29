<?php

declare(strict_types=1);

namespace App\Actions\Sales;

use App\Data\Sales\SaleSessionCheck;
use App\Enums\Orders\OrderRefusalReason;
use App\Exceptions\Orders\OrderRefusal;
use App\Models\Customer;
use App\Models\SaleSession;
use App\States\Sales\SaleSessionStatus\Cart;
use App\Support\Sales\SaleLinking;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Customer step (GS4-01): the customer scans the seller's link code in their app. An unknown or
 * expired code is refused; otherwise the customer is checked like a phone link and, within their
 * limit, the cart is theirs to confirm within 30 minutes.
 */
class ClaimSaleSession
{
    use AsAction;

    public function __construct(private readonly SaleLinking $linking) {}

    public function handle(Customer $customer, string $code): SaleSessionCheck
    {
        return DB::transaction(function () use ($customer, $code): SaleSessionCheck {
            $session = SaleSession::query()->with(['branch', 'merchant'])->where('link_code_hash', SaleSession::hashLinkCode($code))
                ->lockForUpdate()->first();

            if ($session === null || $session->link_code_expires_at === null || $session->link_code_expires_at->isPast() || ! $session->status instanceof Cart) {
                throw new OrderRefusal(OrderRefusalReason::LinkCodeInvalid);
            }

            $check = $this->linking->check($session, $customer);
            $this->linking->apply($session, $customer, $check);

            return $check;
        });
    }
}
