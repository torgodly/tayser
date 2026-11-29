<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Models\Merchant;
use App\Models\MerchantPayment;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The store's payment history to Tayser, newest first (MW-7.3 «سجل الدفعات»): each payment with its
 * reference, method, status and invoice. For the owner and Tayser finance; eager loaded (no N+1).
 */
class ListMerchantPayments
{
    use AsAction;

    public const int MAX_PER_PAGE = 50;

    /**
     * @return LengthAwarePaginator<int, MerchantPayment>
     */
    public function handle(User $actor, Merchant $merchant, int $page = 1, int $perPage = 20): LengthAwarePaginator
    {
        Gate::forUser($actor)->authorize('viewAny', [MerchantPayment::class, $merchant]);

        return $merchant->merchantPayments()
            ->with(['invoice', 'media'])
            ->orderByDesc('paid_on')->orderByDesc('id')
            ->paginate(max(1, min($perPage, self::MAX_PER_PAGE)), ['*'], 'page', max(1, $page));
    }
}
