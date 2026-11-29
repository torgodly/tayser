<?php

declare(strict_types=1);

namespace App\Support\Deductions;

use App\Models\Bank;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * The bank's collection days in Tripoli time (ADR 0001 §8, R3.5, Changelog 3.2): the deduction day
 * (25) and the retry day (28) of each month, and the transfer day (the 1st) of the next month. A
 * month is its first day; a day past the month's end falls on its last day.
 */
final class DeductionCalendar
{
    public static function timezone(): string
    {
        return (string) config('app.display_timezone');
    }

    /**
     * Today's date in Tripoli, at midnight.
     */
    public static function today(?CarbonInterface $now = null): CarbonImmutable
    {
        return CarbonImmutable::instance($now ?? now())->setTimezone(self::timezone())->startOfDay();
    }

    /**
     * The month (its first day) that a moment falls in, in Tripoli.
     */
    public static function monthOf(CarbonInterface $moment): CarbonImmutable
    {
        return CarbonImmutable::instance($moment)->setTimezone(self::timezone())->startOfMonth()->startOfDay();
    }

    /**
     * A stored month (a date column) as a Tripoli month start.
     */
    public static function month(CarbonInterface $date): CarbonImmutable
    {
        return CarbonImmutable::create($date->year, $date->month, 1, 0, 0, 0, self::timezone());
    }

    public static function deductionDate(Bank $bank, CarbonInterface $month): CarbonImmutable
    {
        return self::dayOf(self::month($month), $bank->deduction_day);
    }

    public static function retryDate(Bank $bank, CarbonInterface $month): CarbonImmutable
    {
        return self::dayOf(self::month($month), $bank->retry_day);
    }

    /**
     * When the month's deducted installments are paid to the merchants: the transfer day of the
     * following month (1 December for November, Changelog 3.2).
     */
    public static function transferDate(Bank $bank, CarbonInterface $month): CarbonImmutable
    {
        return self::dayOf(self::month($month)->addMonthNoOverflow(), $bank->transfer_day);
    }

    /**
     * The month of the first deduction day after a delivery (R3.5): an order delivered before the
     * 25th starts that month, one delivered on or after it starts the next.
     */
    public static function firstDeductionMonth(Bank $bank, CarbonInterface $deliveredAt): CarbonImmutable
    {
        $deliveredOn = self::today($deliveredAt);
        $month = self::monthOf($deliveredAt);

        return $deliveredOn->lessThan(self::deductionDate($bank, $month)) ? $month : $month->addMonthNoOverflow();
    }

    private static function dayOf(CarbonImmutable $month, int $day): CarbonImmutable
    {
        return $month->setDay(min(max($day, 1), $month->daysInMonth));
    }
}
