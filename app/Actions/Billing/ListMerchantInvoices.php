<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Models\Merchant;
use App\Models\TayserInvoice;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The store's share invoices, newest month first (MW-7.0 table: invoice, month, amount, due date,
 * status), the upcoming one included. For the owner and Tayser finance; one page query.
 */
class ListMerchantInvoices
{
    use AsAction;

    public const int MAX_PER_PAGE = 50;

    /**
     * @return LengthAwarePaginator<int, TayserInvoice>
     */
    public function handle(User $actor, Merchant $merchant, int $page = 1, int $perPage = 20): LengthAwarePaginator
    {
        Gate::forUser($actor)->authorize('viewAny', [TayserInvoice::class, $merchant]);

        return $merchant->tayserInvoices()
            ->orderByDesc('period_start')->orderByDesc('id')
            ->paginate(max(1, min($perPage, self::MAX_PER_PAGE)), ['*'], 'page', max(1, $page));
    }
}
