<?php

declare(strict_types=1);

return [
    'refusals' => [
        'insufficient_stock' => 'Not enough stock is available (:available available).',
        'quantity_below_reserved' => 'The quantity cannot drop below what open orders have reserved (:reserved).',
        'nothing_reserved' => 'That many pieces are not reserved.',
        'stock_reference_closed' => 'This reservation was already released or sold; reserve again under a new reference.',
        'not_publishable' => 'The product does not meet the publishing conditions yet.',
        'transition_not_allowed' => 'This action is not possible in the current status.',
        'large_price_change' => 'The price changes by more than 30%. Confirm the change to continue.',
        'plan_months_not_offered' => 'Plan lengths must be among those the store offers.',
        'price_missing_for_category' => 'Enter the price this category needs.',
        'category_needs_a_payment_way' => 'A category needs at least one way to pay: installments or cash.',
        'product_not_visible' => 'The product is not available.',
        'already_hidden' => 'This is already hidden.',
        'not_hidden' => 'This product is not hidden.',
        'bundle_limit_reached' => 'You already have :max active bundles. Stop one to activate another.',
        'bundle_items_invalid' => 'A bundle holds :min to :max different, non-archived products of your store.',
        'bundle_item_sold_out' => 'A product in the bundle is unavailable or sold out.',
        'bundle_not_active' => 'The bundle is already stopped.',
        'question_hidden' => 'This question is hidden and cannot be answered.',
        'report_resolved' => 'This report was already handled.',
        'banner_not_publishable' => 'A banner needs an image and a schedule that has not ended, and must not be published already.',
        'banner_target_invalid' => 'The banner target is not available.',
        'import_still_processing' => 'The import is still being processed.',
        'last_variant' => 'This is the product\'s last option. Add another option, or archive the product instead.',
        'variant_has_reservations' => 'This option cannot be removed: open orders have reserved :reserved pieces of it.',
        'variant_on_open_order' => 'This option is on an open order. Remove it once the order is complete.',
    ],
    'import' => [
        'variant_sku_required' => 'This product has several options: give the option SKU to update its quantity.',
        'large_price_change' => 'The price changes by more than 30% (from :old to :new). Upload the file again and confirm large price changes to apply it.',
    ],
];
