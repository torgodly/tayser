<?php

declare(strict_types=1);

namespace App\Support\Text;

/**
 * A person's name as lists show it (merchant-web.md §0 privacy, «سالم و.», «فرج ك.»): the first name and the first
 * letter of the family name, without its «ال».
 */
final class AbbreviatedName
{
    public static function of(string $name): string
    {
        $words = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [$name];

        if (count($words) < 2) {
            return $words[0];
        }

        $family = (string) end($words);
        $family = mb_strlen($family) > 2 && str_starts_with($family, 'ال') ? mb_substr($family, 2) : $family;

        return $words[0].' '.mb_substr($family, 0, 1).'.';
    }
}
