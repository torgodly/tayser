<?php

declare(strict_types=1);

namespace App\Support\Catalog;

use App\Enums\Catalog\CatalogRefusalReason;
use App\Exceptions\Catalog\CatalogRefusal;
use Illuminate\Validation\ValidationException;

/**
 * The panels ask for confirmation of a price change above 30% (MW-2.0 «تنبيه سعر») on their own error key,
 * `large_price_change`, so the form can offer «تأكيد السعر» instead of showing a field error.
 */
final class PriceConfirmation
{
    /**
     * @template T
     *
     * @param  callable(): T  $save
     * @return T
     */
    public static function ask(callable $save): mixed
    {
        try {
            return $save();
        } catch (CatalogRefusal $refusal) {
            if ($refusal->reason !== CatalogRefusalReason::LargePriceChange) {
                throw $refusal;
            }

            throw ValidationException::withMessages(['large_price_change' => $refusal->userMessage()]);
        }
    }
}
