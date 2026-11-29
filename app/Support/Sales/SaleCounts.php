<?php

declare(strict_types=1);

namespace App\Support\Sales;

use App\Models\SaleSession;
use App\States\Sales\SaleSessionStatus\AwaitingCustomer;
use App\States\Sales\SaleSessionStatus\Cart;
use App\States\Sales\SaleSessionStatus\Confirmed;
use App\States\Sales\SaleSessionStatus\Expired;
use App\States\Sales\SaleSessionStatus\RejectedByCustomer;
use Illuminate\Support\Collection;

/**
 * The in-store sale KPIs of a set of today's sessions (MW-1.2 «جلسات البيع اليوم»): today, confirmed, waiting for the
 * customer, expired and still open.
 */
final class SaleCounts
{
    /**
     * @param  Collection<int, SaleSession>  $sessions
     * @return array{today: int, confirmed: int, awaiting_customer: int, expired: int, open: int}
     */
    public static function of(Collection $sessions): array
    {
        $count = fn (string $state): int => $sessions->filter(fn (SaleSession $session): bool => $session->status instanceof $state)->count();

        return [
            'today' => $sessions->count(),
            'confirmed' => $count(Confirmed::class),
            'awaiting_customer' => $count(AwaitingCustomer::class),
            'expired' => $count(Expired::class),
            'open' => $count(Cart::class) + $count(AwaitingCustomer::class) + $count(RejectedByCustomer::class),
        ];
    }
}
