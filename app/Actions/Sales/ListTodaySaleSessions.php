<?php

declare(strict_types=1);

namespace App\Actions\Sales;

use App\Data\Orders\OrderListFilter;
use App\Models\Merchant;
use App\Models\SaleSession;
use App\Models\User;
use App\States\Sales\SaleSessionStatus\AwaitingCustomer;
use App\States\Sales\SaleSessionStatus\Cart;
use App\States\Sales\SaleSessionStatus\Confirmed;
use App\States\Sales\SaleSessionStatus\Expired;
use App\States\Sales\SaleSessionStatus\RejectedByCustomer;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Today's in-store sales (MW-1.2 «جلسات البيع اليوم», Tripoli day): each session with its customer
 * and status, plus the KPIs (today, confirmed, waiting for the customer, expired, open).
 * Branch-bound staff see their branch only.
 */
class ListTodaySaleSessions
{
    use AsAction;

    /**
     * @return array{sessions: Collection<int, SaleSession>, counts: array{today: int, confirmed: int, awaiting_customer: int, expired: int, open: int}}
     */
    public function handle(User $actor, Merchant $merchant): array
    {
        Gate::forUser($actor)->authorize('viewAny', [SaleSession::class, $merchant]);

        $sessions = SaleSession::query()->whereBelongsTo($merchant)
            ->when($actor->branch_id !== null, fn ($scoped) => $scoped->where('branch_id', $actor->branch_id))
            ->where('created_at', '>=', now()->setTimezone(OrderListFilter::TIMEZONE)->startOfDay()->utc())
            ->with(['customer', 'branch', 'seller'])->latest('id')->get();

        $count = fn (string $state): int => $sessions->filter(fn (SaleSession $session): bool => $session->status instanceof $state)->count();

        return [
            'sessions' => $sessions,
            'counts' => [
                'today' => $sessions->count(),
                'confirmed' => $count(Confirmed::class),
                'awaiting_customer' => $count(AwaitingCustomer::class),
                'expired' => $count(Expired::class),
                'open' => $count(Cart::class) + $count(AwaitingCustomer::class) + $count(RejectedByCustomer::class),
            ],
        ];
    }
}
