<?php

declare(strict_types=1);

namespace Database\Seeders\Concerns;

use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Carbon;

/**
 * Replays demo history through the real actions on fixed Tripoli moments, so the demo always shows
 * the same dates. A replay runs only once the seeding clock has passed its last step (nothing is
 * dated in the future), and the seeding clock is put back afterwards.
 */
trait ReplaysOnFixedClock
{
    private static function tripoli(string $moment): CarbonImmutable
    {
        return CarbonImmutable::parse($moment, 'Africa/Tripoli');
    }

    private function hasReached(string $lastStep): bool
    {
        return CarbonImmutable::now()->greaterThanOrEqualTo(self::tripoli($lastStep));
    }

    /**
     * Runs the replay and restores the seeding clock, even when a step throws.
     *
     * @param  Closure(): void  $replay
     */
    private function replayed(Closure $replay): void
    {
        $seedingClock = Carbon::getTestNow();
        $seedingImmutableClock = CarbonImmutable::getTestNow();

        try {
            $replay();
        } finally {
            Carbon::setTestNow($seedingClock);
            CarbonImmutable::setTestNow($seedingImmutableClock);
        }
    }

    /**
     * Moves the clock to a Tripoli moment (stored as UTC).
     */
    private function at(string $tripoliMoment): void
    {
        $moment = self::tripoli($tripoliMoment)->utc();
        Carbon::setTestNow($moment);
        CarbonImmutable::setTestNow($moment);
    }
}
