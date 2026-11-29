<?php

declare(strict_types=1);

namespace App\Actions\Orders;

use App\Data\Orders\OrderListFilter;
use App\Enums\Orders\PaymentType;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Tayser's order KPI tabs for the current Tripoli month (A-5.0): orders by way of paying, those
 * waiting at the store, and those rejected automatically, in one grouped query.
 */
class CountPlatformOrders
{
    use AsAction;

    /**
     * @return array{total: int, installment: int, cash: int, at_merchant: int, auto_rejected: int}
     */
    public function handle(User $actor): array
    {
        Gate::forUser($actor)->authorize('monitor', Order::class);

        $rows = Order::query()->where('created_at', '>=', now()->setTimezone(OrderListFilter::TIMEZONE)->startOfMonth()->utc())
            ->toBase()->selectRaw('status, payment_type, count(*) as total')->groupBy('status', 'payment_type')->get()
            ->map(fn (object $row): array => (array) $row);

        $count = fn (callable $matches): int => (int) $rows->filter($matches)->sum('total');

        return [
            'total' => $count(fn (): bool => true),
            'installment' => $count(fn (array $row): bool => $row['payment_type'] === PaymentType::Installment->value),
            'cash' => $count(fn (array $row): bool => $row['payment_type'] === PaymentType::Cash->value),
            'at_merchant' => $count(fn (array $row): bool => in_array($row['status'], OrderListFilter::TABS['needs_action'], true)),
            'auto_rejected' => $count(fn (array $row): bool => $row['status'] === 'auto_rejected'),
        ];
    }
}
