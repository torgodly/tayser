<?php

declare(strict_types=1);

namespace App\Enums\Catalog;

/**
 * Every expected refusal of the Catalog domain, with the form field it belongs to. Messages
 * live in `lang/{ar,en}/catalog.php` under `refusals.<value>`.
 */
enum CatalogRefusalReason: string
{
    case InsufficientStock = 'insufficient_stock';
    case QuantityBelowReserved = 'quantity_below_reserved';
    case NothingReserved = 'nothing_reserved';
    case StockReferenceClosed = 'stock_reference_closed';
    case NotPublishable = 'not_publishable';
    case TransitionNotAllowed = 'transition_not_allowed';
    case LargePriceChange = 'large_price_change';
    case PlanMonthsNotOffered = 'plan_months_not_offered';
    case PriceMissingForCategory = 'price_missing_for_category';
    case CategoryNeedsAPaymentWay = 'category_needs_a_payment_way';
    case ProductNotVisible = 'product_not_visible';
    case AlreadyHidden = 'already_hidden';
    case NotHidden = 'not_hidden';
    case BundleLimitReached = 'bundle_limit_reached';
    case BundleItemsInvalid = 'bundle_items_invalid';
    case BundleItemSoldOut = 'bundle_item_sold_out';
    case BundleNotActive = 'bundle_not_active';
    case QuestionHidden = 'question_hidden';
    case ReportResolved = 'report_resolved';
    case BannerNotPublishable = 'banner_not_publishable';
    case BannerTargetInvalid = 'banner_target_invalid';
    case ImportStillProcessing = 'import_still_processing';
    case LastVariant = 'last_variant';
    case VariantHasReservations = 'variant_has_reservations';
    case VariantOnOpenOrder = 'variant_on_open_order';

    public function field(): string
    {
        return match ($this) {
            self::InsufficientStock, self::QuantityBelowReserved, self::NothingReserved => 'quantity',
            self::LargePriceChange, self::PriceMissingForCategory => 'price',
            self::PlanMonthsNotOffered => 'allowed_plan_months',
            self::BundleItemsInvalid, self::BundleItemSoldOut => 'products',
            self::BannerTargetInvalid => 'target',
            default => 'general',
        };
    }
}
