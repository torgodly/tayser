<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Operational policies the owner left open, stored so the Tayser general manager can adjust them
 * (ADR 0006 «Operations settings»). Platform-wide; changed through UpdateOperationsSettings, which
 * applies at once and is audited.
 */
class OperationsSettings extends Settings
{
    public const int PICKUP_CODE_MIN_LENGTH = 4;

    public const int PICKUP_CODE_MAX_LENGTH = 8;

    /** «بدء التجهيز» right after a partial acceptance, before the customer confirms the rest (MW-3.2). */
    public bool $prepare_before_customer_confirms;

    /** Digits of a newly issued pickup code (R7.4, MW-1.4); codes already issued keep theirs. */
    public int $pickup_code_length;

    /** Sellers answer their branch's orders like a branch manager (MW-3.2 buttons for «البائع»). */
    public bool $sellers_respond_to_orders;

    /** Sellers see the store's product and bundle prices on MW-2. */
    public bool $sellers_see_product_prices;

    public static function group(): string
    {
        return 'operations';
    }
}
