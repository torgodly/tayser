<?php

declare(strict_types=1);

namespace App\Data\Organizations;

use InvalidArgumentException;

/**
 * A branch's weekly opening hours (MW-11.1): for each day (0 = Sunday … 6 = Saturday) an opening
 * and closing time in Tripoli time, or closed. Closing after midnight is not supported.
 */
final readonly class WorkingHours
{
    /**
     * @param  array<int, array{opens: string, closes: string}|null>  $days
     */
    public function __construct(public array $days)
    {
        foreach ($days as $day => $hours) {
            if ($day < 0 || $day > 6 || ($hours !== null && ! self::validRange($hours))) {
                throw new InvalidArgumentException('Each day is 0-6 with HH:MM opening before closing.');
            }
        }
    }

    /**
     * @return array<int, array{opens: string, closes: string}|null>
     */
    public function toArray(): array
    {
        $days = [];

        foreach (range(0, 6) as $day) {
            $days[$day] = $this->days[$day] ?? null;
        }

        return $days;
    }

    /**
     * @param  array{opens: string, closes: string}  $hours
     */
    private static function validRange(array $hours): bool
    {
        $pattern = '/^([01]\d|2[0-3]):[0-5]\d$/';

        return preg_match($pattern, $hours['opens']) === 1 && preg_match($pattern, $hours['closes']) === 1 && $hours['opens'] < $hours['closes'];
    }
}
