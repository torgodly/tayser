<?php

declare(strict_types=1);

namespace App\Support\Organizations;

/**
 * A rate in basis points written as a percentage for people: 2000 → "20%", 1850 → "18.5%".
 */
final class RatePercent
{
    public static function format(int $basisPoints): string
    {
        $fraction = rtrim(str_pad((string) ($basisPoints % 100), 2, '0', STR_PAD_LEFT), '0');

        return intdiv($basisPoints, 100).($fraction === '' ? '' : '.'.$fraction).'%';
    }
}
