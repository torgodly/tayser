<?php

declare(strict_types=1);

namespace App\Enums\Catalog;

use App\Enums\Concerns\HasTranslatedLabel;

/**
 * The stock signal shown in MW-2.0: out of stock, low (fewer than 3 available) or in stock.
 */
enum StockLevel: string
{
    use HasTranslatedLabel;

    case InStock = 'in_stock';
    case Low = 'low';
    case Out = 'out';

    /** Fewer than this many available pieces is "low" (قاربت على النفاد: أقل من 3 قطع). */
    public const int LOW_THRESHOLD = 3;

    public static function forAvailable(int $available): self
    {
        return match (true) {
            $available <= 0 => self::Out,
            $available < self::LOW_THRESHOLD => self::Low,
            default => self::InStock,
        };
    }
}
