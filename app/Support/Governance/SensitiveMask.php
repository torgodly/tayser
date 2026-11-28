<?php

declare(strict_types=1);

namespace App\Support\Governance;

use App\Enums\Governance\SensitiveField;
use App\Support\Money\Lyd;

/**
 * How masked and revealed sensitive values look (ADR 0003 §4): the national ID keeps only its
 * last 4 digits, the salary is hidden entirely.
 */
final class SensitiveMask
{
    private const string DOT = '•';

    public static function mask(SensitiveField $field, string|Lyd $value): string
    {
        return match ($field) {
            SensitiveField::NationalId => str_repeat(self::DOT, 8).' '.substr(self::digits($value), -4),
            SensitiveField::Salary => str_repeat(self::DOT, 6).' د.ل',
        };
    }

    public static function reveal(SensitiveField $field, string|Lyd $value): string
    {
        return $value instanceof Lyd ? $value->format() : $value;
    }

    private static function digits(string|Lyd $value): string
    {
        return (string) preg_replace('/\D/', '', $value instanceof Lyd ? (string) $value->dirham() : $value);
    }
}
