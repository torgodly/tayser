<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Models\MerchantPayment;
use App\Models\TayserInvoice;
use App\Models\User;
use App\States\Billing\PendingVerification;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Payments owners reported that Tayser finance has to verify, the earliest answer date first
 * (MW-7.2 «نتحقق خلال يوم عمل»). Eager loaded with the store, the invoice and the receipt.
 */
class ListPaymentVerificationQueue
{
    use AsAction;

    public const int MAX_PER_PAGE = 50;

    /**
     * @return LengthAwarePaginator<int, MerchantPayment>
     */
    public function handle(User $actor, int $page = 1, int $perPage = 20): LengthAwarePaginator
    {
        Gate::forUser($actor)->authorize('manageReceivables', TayserInvoice::class);

        return MerchantPayment::query()->whereState('status', PendingVerification::class)
            ->with(['merchant', 'invoice', 'media'])
            ->orderBy('verify_by')->orderBy('id')
            ->paginate(max(1, min($perPage, self::MAX_PER_PAGE)), ['*'], 'page', max(1, $page));
    }
}
