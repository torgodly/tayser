<?php

declare(strict_types=1);

namespace App\Support\Money;

use InvalidArgumentException;

/**
 * A dinar amount as staff type it: Arabic-Indic («٣٣٠٫٥») or Persian digits and the Arabic decimal and thousands
 * separators become the Latin form, then Lyd::of reads it. Anything else (letters, a decimal comma, more than 3
 * decimals) is not an amount.
 */
final class AmountInput
{
    private const array LATIN = [
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        '٫' => '.', '٬' => ',',
    ];

    /**
     * The typed value with Latin digits, for validation to read; other types pass through.
     */
    public static function normalize(mixed $value): mixed
    {
        return is_string($value) ? strtr(trim($value), self::LATIN) : $value;
    }

    /**
     * The amount, or null when the value is not one.
     */
    public static function parse(mixed $value): ?Lyd
    {
        $normalized = self::normalize($value);

        if (is_int($normalized)) {
            return Lyd::ofDirham($normalized * 1000);
        }

        if (! is_string($normalized) && ! is_float($normalized)) {
            return null;
        }

        try {
            return Lyd::of((string) $normalized);
        } catch (InvalidArgumentException) {
            return null;
        }
    }
}
