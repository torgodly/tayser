<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Bank;
use App\Models\Customer;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * The shape of الريادة · فرع قرجي's demo history for the merchant home (MW-1.0 4103:40202), shared by the seeders
 * that build it: twelve months of installment sales ending in the real current month (Tripoli), the last 30 days of
 * which go through the real actions (MerchantHomeDemoSeeder) and the older days in bulk (MerchantHistoryDemoSeeder),
 * plus the Tripoli moments the other demo seeders date their orders to.
 */
final class MerchantHomeDemoPlan
{
    public const string TIMEZONE = 'Africa/Tripoli';

    /** Installment sales at the store's price per month, oldest first, the current month last («+12.4% عن الشهر الماضي»). */
    public const array MONTH_TARGETS = [
        195_800_000, 226_800_000, 211_300_000, 268_000_000, 252_500_000, 298_900_000,
        283_500_000, 324_700_000, 309_200_000, 350_400_000, 366_800_000, 412_300_000,
    ];

    /** The days (today included) that go through the real actions. */
    public const int WINDOW_DAYS = 30;

    /** The store's catalogue in the order the history cycles through it (best sellers more often). */
    public const array MIX = [
        'سامسونج Galaxy A55', 'غسالة LG 9 كيلو', 'سامسونج Galaxy S24', 'لابتوب Lenovo IdeaPad 3', 'سامسونج Galaxy A55',
        'ثلاجة LG 18 قدم', 'غسالة LG 9 كيلو', 'تلفزيون TCL 55', 'سامسونج Galaxy A55', 'لابتوب HP Pavilion',
        'لابتوب Lenovo IdeaPad 3', 'مكيف جري 18000 وحدة', 'ساعة Galaxy Watch6', 'سامسونج Galaxy S24', 'سماعات JBL Tune 520',
    ];

    private const array FIRST_NAMES = ['حسن', 'مها', 'هناء', 'خالد', 'سالم', 'نوال', 'عادل', 'ريم', 'فرج', 'آمنة', 'وليد', 'سعاد', 'طارق', 'ليلى', 'مصطفى', 'هدى', 'أنس', 'زينب', 'جمال', 'رانيا'];

    private const array FAMILY_NAMES = ['الزوي', 'التاجوري', 'العريبي', 'بن عمران'];

    public static function now(): CarbonImmutable
    {
        return CarbonImmutable::now(self::TIMEZONE);
    }

    /**
     * A Tripoli moment some days ago at a time of day («10:15»).
     */
    public static function at(int $daysAgo, string $time): CarbonImmutable
    {
        [$hour, $minute] = array_map(intval(...), explode(':', $time));

        return self::now()->startOfDay()->subDays($daysAgo)->setTime($hour, $minute);
    }

    /**
     * A moment today, as a share of the time since midnight (0.5: halfway from midnight to now).
     */
    public static function today(float $share): CarbonImmutable
    {
        $midnight = self::now()->startOfDay();

        return $midnight->addSeconds((int) ($share * $midnight->diffInSeconds(self::now())));
    }

    /**
     * A moment of today's working day, as a share of the time from 08:00 to now (from midnight when the demo is seeded
     * before 09:00), so the branch's steps today read like a shift («خرج 10:12 ص») and never lie ahead.
     */
    public static function workday(float $share): CarbonImmutable
    {
        $opening = self::now()->startOfDay()->setTime(8, 0);
        $start = self::now()->greaterThan($opening->addHour()) ? $opening : self::now()->startOfDay();

        return $start->addSeconds((int) ($share * $start->diffInSeconds(self::now())));
    }

    /**
     * A moment yesterday after this time of day, so an order placed then is still within its 24 hours to answer and
     * was not yet waiting this time yesterday («+2 من أمس» counts the orders waiting now against then).
     */
    public static function yesterdayEvening(int $minutesEarlier): CarbonImmutable
    {
        $now = self::now();
        $gap = (int) $now->subDay()->diffInMinutes($now->startOfDay());

        return $now->startOfDay()->subMinutes(intdiv($gap, 3) + min($minutesEarlier, intdiv($gap, 3)));
    }

    /**
     * The first day of the real-actions window.
     */
    public static function windowStart(): CarbonImmutable
    {
        return self::now()->startOfDay()->subDays(self::WINDOW_DAYS - 1);
    }

    /**
     * The first day of each of the twelve months, oldest first.
     *
     * @return list<CarbonImmutable>
     */
    public static function months(): array
    {
        $first = self::now()->startOfMonth()->subMonthsNoOverflow(count(self::MONTH_TARGETS) - 1);

        return array_map(fn (int $offset): CarbonImmutable => $first->addMonthsNoOverflow($offset), array_keys(self::MONTH_TARGETS));
    }

    /**
     * Orders placed on a window day before the current month: 3 to 8, fixed by the date so the bulk history can
     * leave room for them in that month's total.
     *
     * @return list<string>
     */
    public static function previousMonthDay(CarbonImmutable $day): array
    {
        $count = 3 + ($day->day * 5) % 6;

        return array_map(fn (int $each): string => self::MIX[($day->day + $each * 4) % count(self::MIX)], range(0, $count - 1));
    }

    /**
     * The history's buyers at مصرف الجمهورية: forty active customers with room for a year of purchases.
     *
     * @return Collection<int, Customer>
     */
    public static function customers(Bank $bank): Collection
    {
        return collect(range(0, 39))->map(function (int $index) use ($bank): Customer {
            $phone = sprintf('+21892558%04d', $index);

            return Customer::query()->where('phone', $phone)->first() ?? Customer::factory()->active($bank, salaryAmount: 12_000_000)->create([
                'name' => self::FIRST_NAMES[$index % 20].' '.self::FAMILY_NAMES[intdiv($index, 10)],
                'phone' => $phone,
            ]);
        });
    }
}
