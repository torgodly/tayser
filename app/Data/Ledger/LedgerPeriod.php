<?php

declare(strict_types=1);

namespace App\Data\Ledger;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * A span of posting times: `from` inclusive, `until` exclusive, either end open. Months are
 * Tripoli calendar months (ADR 0001 §8), held as UTC instants like the stored times.
 */
final readonly class LedgerPeriod
{
    public function __construct(
        public ?CarbonImmutable $from = null,
        public ?CarbonImmutable $until = null,
    ) {}

    /**
     * The Tripoli calendar month containing the given day.
     */
    public static function month(CarbonInterface $day): self
    {
        $start = self::monthStart($day);

        return new self($start->utc(), $start->addMonth()->utc());
    }

    /**
     * Everything posted before the given instant.
     */
    public static function before(CarbonInterface $instant): self
    {
        return new self(null, CarbonImmutable::instance($instant)->utc());
    }

    /**
     * The first instant of the Tripoli month containing the given day.
     */
    public static function monthStart(CarbonInterface $day): CarbonImmutable
    {
        return CarbonImmutable::instance($day)->setTimezone(self::businessTimezone())->startOfMonth();
    }

    public static function businessTimezone(): string
    {
        return (string) config('app.display_timezone');
    }
}
