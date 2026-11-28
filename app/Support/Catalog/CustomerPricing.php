<?php

declare(strict_types=1);

namespace App\Support\Catalog;

use App\Data\Catalog\CustomerPriceQuote;
use App\Data\Catalog\PlanOffer;
use App\Data\Catalog\PricingTerms;
use App\Enums\Plans\PlanDuration;
use App\Support\Money\Lyd;
use InvalidArgumentException;

/**
 * Turns merchant prices into customer prices (ADR 0002 §4–5): installment price = merchant
 * installment price × (1 + p), cash price = merchant cash price × (1 + p/2), and one plan per
 * month count the merchant offers and the item allows, kept only when its monthly installment
 * lies inside the merchant's minimum and maximum (R2.5; plans outside are not offered).
 */
final class CustomerPricing
{
    public static function quote(PricingTerms $terms): CustomerPriceQuote
    {
        $installmentPrice = self::installmentPrice($terms);
        $plans = $installmentPrice === null ? [] : self::plans($terms, $installmentPrice);

        return new CustomerPriceQuote(
            installmentPrice: $plans === [] ? null : $installmentPrice,
            plans: $plans,
            cashPrice: $terms->cashAllowed ? $terms->merchantCashPrice?->withMarkup($terms->merchant->rate()->half()) : null,
        );
    }

    private static function installmentPrice(PricingTerms $terms): ?Lyd
    {
        if (! $terms->installmentsAllowed || ! $terms->merchant->sellsOnInstallments()) {
            return null;
        }

        return $terms->merchantInstallmentPrice?->withMarkup($terms->merchant->rate());
    }

    /**
     * @return list<PlanOffer>
     */
    private static function plans(PricingTerms $terms, Lyd $price): array
    {
        $offers = [];

        foreach (PlanDuration::cases() as $months) {
            if (! in_array($months, $terms->allowedMonths, true) || ! in_array($months, $terms->merchant->offeredPlanDurations(), true)) {
                continue;
            }

            $offer = self::offer($price, $months);

            if ($offer !== null && self::withinBounds($terms, $offer->monthly)) {
                $offers[] = $offer;
            }
        }

        return $offers;
    }

    private static function offer(Lyd $price, PlanDuration $months): ?PlanOffer
    {
        try {
            $installments = $price->installments($months);
        } catch (InvalidArgumentException) {
            return null; // too small to split over this many months
        }

        return new PlanOffer($months, $installments[0], $installments[count($installments) - 1], $price);
    }

    private static function withinBounds(PricingTerms $terms, Lyd $monthly): bool
    {
        $minimum = $terms->merchant->minInstallment();
        $maximum = $terms->merchant->maxInstallment();

        return ($minimum === null || ! $minimum->isGreaterThan($monthly))
            && ($maximum === null || $monthly->isLessThanOrEqualTo($maximum));
    }
}
