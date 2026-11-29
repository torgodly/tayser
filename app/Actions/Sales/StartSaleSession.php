<?php

declare(strict_types=1);

namespace App\Actions\Sales;

use App\Data\Sales\SaleLine;
use App\Models\Branch;
use App\Models\SaleSession;
use App\Models\User;
use App\Support\Sales\SaleCart;
use Illuminate\Support\Facades\Gate;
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
}
