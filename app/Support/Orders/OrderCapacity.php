<?php

declare(strict_types=1);

namespace App\Support\Orders;

use App\Contracts\Customers\CommittedObligations;
use App\Contracts\Customers\CustomerCapacity;
use App\Data\Orders\PlannedLine;
use App\Data\Orders\PlannedOrder;
use App\Enums\Customers\CapacityHoldStatus;
use App\Enums\Orders\OrderRefusalReason;
use App\Enums\Plans\PlanDuration;
use App\Exceptions\Orders\OrderRefusal;
use App\Models\CapacityHold;
use App\Models\Customer;
use App\Support\Money\Lyd;

/**
 * The customer's monthly capacity seen from orders (docs/domain.md §8.1, R1.4): the sum of every
 * new order's installments against what the customer has available. An over-limit cart is refused
 * with the monthly difference and what the customer can do; the available amount itself is never
 * reported (merchant-web.md §0 privacy).
 */
final readonly class OrderCapacity
{
    public function __construct(private CustomerCapacity $capacity, private CommittedObligations $obligations) {}

    /**
     * @param  list<PlannedOrder>  $orders
     */
    public function ensureAffordable(Customer $customer, array $orders): void
    {
        $needed = Lyd::sum(...array_map(fn (PlannedOrder $order): Lyd => $order->capacityAmount(), $orders));
        $available = $this->capacity->available($customer);

        if ($needed->isGreaterThan($available)) {
            throw new OrderRefusal(OrderRefusalReason::OverLimit, [
                'difference_amount' => $needed->minus($available)->dirham(),
                'difference' => $needed->minus($available)->format(),
                'suggestions' => $this->suggestions($orders, $available),
            ]);
        }
    }

    /**
     * How far the customer's held and committed installments exceed their limit now (zero when
     * they fit), e.g. after the bank lowered the limit (MW-3.4 «المتاح تغيّر»).
     */
    public function overcommitment(Customer $customer): Lyd
    {
        $held = Lyd::ofDirham((int) CapacityHold::query()->whereBelongsTo($customer)
            ->where('status', CapacityHoldStatus::Held)->sum('monthly_amount'));
        $over = $held->plus($this->obligations->monthlyTotal($customer))->minus($customer->monthlyLimit());

        return $over->isGreaterThan(Lyd::zero()) ? $over : Lyd::zero();
    }

    /**
     * GS3-02: fewer items always helps; a longer plan only when the longest one fits; a merchant
     * may also ask the bank for a limit increase.
     *
     * @param  list<PlannedOrder>  $orders
     * @return list<string>
     */
    private function suggestions(array $orders, Lyd $available): array
    {
        $longest = Lyd::zero();

        foreach ($orders as $order) {
            foreach ($order->lines as $line) {
                $longest = $longest->plus($this->longestPlanMonthly($line));
            }
        }

        $longerHelps = $longest->isLessThanOrEqualTo($available)
            && array_filter($orders, fn (PlannedOrder $order): bool => $order->months !== PlanDuration::TwelveMonths) !== [];

        return array_values(array_filter(['fewer_items', $longerHelps ? 'longer_plan' : null, 'limit_increase']));
    }

    private function longestPlanMonthly(PlannedLine $line): Lyd
    {
        $longest = $line->quote->featuredPlan();

        if ($longest === null) {
            return $line->capacityAmount();
        }

        $unit = $longest->last->isGreaterThan($longest->monthly) ? $longest->last : $longest->monthly;

        return $unit->multipliedBy($line->quantity);
    }
}
