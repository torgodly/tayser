<?php

declare(strict_types=1);

namespace App\Actions\Sales;

use App\Enums\Orders\OrderNotice;
use App\Enums\Sales\SaleSessionOutcome;
use App\Models\Customer;
use App\Models\SaleSession;
use App\Notifications\Orders\OrderNotification;
use App\States\Sales\SaleSessionStatus\RejectedByCustomer;
use App\Support\Sales\CustomerSession;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Customer step: the customer declines the in-store cart in their app (MW-1.2 «الزبون رفض
 * الطلب»). Nothing was reserved; the seller is told and may edit the cart and send it again.
 */
class RejectSaleSession
{
    use AsAction;

    public function handle(Customer $customer, SaleSession $session): SaleSession
    {
        return DB::transaction(function () use ($customer, $session): SaleSession {
            $locked = CustomerSession::lockFor($customer, $session);
            $locked->forceFill(['outcome' => SaleSessionOutcome::RejectedByCustomer, 'confirm_by' => null]);
            $locked->status->transitionTo(RejectedByCustomer::class);
            $locked->seller->notify(OrderNotification::aboutSale(OrderNotice::SaleRejected, $locked));

            return $locked;
        });
    }
}
