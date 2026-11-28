<?php

declare(strict_types=1);

namespace App\Enums\Ledger;

/**
 * Age bands for open receivables, counted in whole days since the amount was posted.
 */
enum AgingBucket: string
{
    case UpTo30 = '0_30';
    case From31To60 = '31_60';
    case From61To90 = '61_90';
    case Over90 = '90_plus';

    public static function forAge(int $days): self
    {
        return match (true) {
            $days <= 30 => self::UpTo30,
            $days <= 60 => self::From31To60,
            $days <= 90 => self::From61To90,
            default => self::Over90,
        };
    }

    public function label(): string
    {
        return __("ledger.aging_buckets.{$this->value}");
    }
}
