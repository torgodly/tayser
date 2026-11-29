<?php

declare(strict_types=1);

namespace App\Support\Orders;

use App\Data\Orders\CartLine;
use App\Data\Orders\CheckoutCart;
use App\Data\Orders\PlannedLine;
use App\Data\Orders\PlannedOrder;
use App\Enums\Orders\OrderRefusalReason;
use App\Enums\Orders\PaymentType;
use App\Enums\Plans\PlanDuration;
use App\Exceptions\Orders\OrderRefusal;
use App\Models\Branch;
use App\Models\Merchant;
use InvalidArgumentException;

/**
 * Splits priced lines into one planned order per merchant (R1.4) and applies the plan the
 * customer picked for each: the months must be offered by the store and allowed by every product
 * in it, and the order's monthly installment must lie within the store's minimum and maximum
 * (R2.5). Cash orders carry no plan.
 */
final class PlanSelection
{
    /**
     * @param  list<array{CartLine, PlannedLine}>  $priced
     * @return list<PlannedOrder>
     */
    public static function apply(array $priced, CheckoutCart $cart): array
    {
        $groups = [];

        foreach ($priced as [$line, $planned]) {
            $merchant = $line->variant->product->merchant;
            $group = $groups[$merchant->id] ?? ['merchant' => $merchant, 'branch' => $line->branch, 'lines' => []];

            if ($group['branch']->id !== $line->branch->id) {
                throw new OrderRefusal(OrderRefusalReason::OneBranchPerStore, ['store' => $merchant->displayName()]);
            }

            $group['lines'][] = $planned;
            $groups[$merchant->id] = $group;
        }

        return array_values(array_map(
            fn (array $group): PlannedOrder => self::plan($group['merchant'], $group['branch'], $group['lines'], $cart),
            $groups,
        ));
    }

    /**
     * @param  list<PlannedLine>  $lines
     */
    private static function plan(Merchant $merchant, Branch $branch, array $lines, CheckoutCart $cart): PlannedOrder
    {
        if ($cart->paymentType === PaymentType::Cash) {
            return new PlannedOrder($merchant, $branch, null, $lines);
        }

        $months = $cart->plans[$merchant->id] ?? null;
        $refusal = new OrderRefusal(OrderRefusalReason::PlanNotOffered, ['store' => $merchant->displayName()]);

        if ($months === null || ! self::offered($merchant, $lines, $months)) {
            throw $refusal;
        }

        try {
            $order = new PlannedOrder($merchant, $branch, $months, array_map(fn (PlannedLine $line): PlannedLine => $line->withPlan($months), $lines));
        } catch (InvalidArgumentException) {
            throw $refusal; // a line too small to split over this many months
        }

        $minimum = $merchant->minInstallment();
        $maximum = $merchant->maxInstallment();

        if (($minimum !== null && $minimum->isGreaterThan($order->monthly())) || ($maximum !== null && $order->monthly()->isGreaterThan($maximum))) {
            throw $refusal;
        }

        return $order;
    }

    /**
     * @param  list<PlannedLine>  $lines
     */
    private static function offered(Merchant $merchant, array $lines, PlanDuration $months): bool
    {
        if (! in_array($months, $merchant->offeredPlanDurations(), true)) {
            return false;
        }

        foreach ($lines as $line) {
            if (! in_array($months, $line->variant->product->allowedPlanDurations(), true)) {
                return false;
            }
        }

        return true;
    }
}
