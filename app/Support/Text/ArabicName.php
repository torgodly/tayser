<?php

declare(strict_types=1);

namespace App\Support\Text;

/**
 * Compares names the way people write them in Arabic: hamza forms of alef, taa marbuta and alef
 * maqsura are folded, case and repeated spaces are ignored, and the company suffixes «شركة» and
 * «ش.م.م» do not count. Used to check an account holder against the commercial register.
 */
final class ArabicName
{
    private const array LEGAL_FORMS = ['شركه', 'ش.م.م', 'ش م م', 'llc', 'co.', 'company'];

    public static function normalise(string $name): string
    {
        $name = str_replace(['أ', 'إ', 'آ', 'ة', 'ى', 'ـ'], ['ا', 'ا', 'ا', 'ه', 'ي', ''], $name);
        $name = mb_strtolower((string) preg_replace('/\s+/u', ' ', trim($name)));
        $words = array_filter(explode(' ', $name), fn (string $word): bool => ! in_array($word, self::LEGAL_FORMS, true));

        return implode(' ', $words);
    }

    public static function same(string $first, string $second): bool
    {
        $first = self::normalise($first);

        return $first !== '' && $first === self::normalise($second);
    }
}
