<?php

declare(strict_types=1);

namespace Database\Seeders;

/**
 * What the current month's window days still have to sell so the merchant home reads as Figma (MW-1.0 4103:40202):
 * «الأكثر طلباً» Galaxy A55 38, LG washer 21, IdeaPad 14 and 85 others (none of them more than 13, so the top three
 * stay on top), and installment sales near 412,300.00. Given what the month already has, it picks the units and
 * spreads them over the days, 3 to 8 a day.
 */
final class MerchantHomeDemoBag
{
    /** @var array<string, int> */
    public const array TOP = ['سامسونج Galaxy A55' => 38, 'غسالة LG 9 كيلو' => 21, 'لابتوب Lenovo IdeaPad 3' => 14];

    public const int OTHERS = 85;

    public const int OTHER_CAP = 13;

    /** @var list<string> */
    public const array OTHER_PRODUCTS = [
        'سامسونج Galaxy S24', 'لابتوب HP Pavilion', 'ثلاجة LG 18 قدم', 'مكيف جري 18000 وحدة',
        'تلفزيون TCL 55', 'ساعة Galaxy Watch6', 'سماعات JBL Tune 520', 'شاحن أنكر 30 واط',
    ];

    /**
     * @param  array<string, int>  $prices  the store's installment price of each product (dirham)
     */
    public function __construct(private array $prices) {}

    /**
     * The units left to sell this month, in a mixed order.
     *
     * @param  array<string, int>  $sold  quantities this month already has, by product
     * @return list<string>
     */
    public function units(array $sold, int $amountSoFar, int $target): array
    {
        $counts = [];

        foreach (self::TOP as $name => $quantity) {
            $counts[$name] = max(0, $quantity - ($sold[$name] ?? 0));
            $amountSoFar += $counts[$name] * $this->prices[$name];
        }

        $othersSold = array_sum(array_diff_key($sold, self::TOP));
        $counts += $this->others($sold, max(0, self::OTHERS - $othersSold), $target - $amountSoFar);
        $units = [];

        foreach ($counts as $name => $quantity) {
            array_push($units, ...array_fill(0, $quantity, $name));
        }

        $order = array_map(fn (int $index): int => ($index * 37) % max(1, count($units)), array_keys($units));
        array_multisort($order, $units);

        return $units;
    }

    /**
     * How many of each day's units: 3 to 8 a day, in a wave, adding up to the units (or as close as the days allow).
     *
     * @return list<int>
     */
    public static function perDay(int $days, int $units): array
    {
        $counts = array_map(fn (int $day): int => 3 + ($day * 5) % 6, range(0, max(0, $days - 1)));
        $target = min(max($units, 3 * $days), 8 * $days);

        for ($turn = 0; array_sum($counts) !== $target && $days > 0; $turn++) {
            $day = $turn % $days;
            $counts[$day] += array_sum($counts) < $target ? ($counts[$day] < 8 ? 1 : 0) : ($counts[$day] > 3 ? -1 : 0);
        }

        return $days === 0 ? [] : $counts;
    }

    /**
     * The other products' units: `$units` of them, none above the cap, whose prices come as near `$amount` as moving
     * one unit at a time from one product to another gets.
     *
     * @param  array<string, int>  $sold
     * @return array<string, int>
     */
    private function others(array $sold, int $units, int $amount): array
    {
        $caps = [];

        foreach (self::OTHER_PRODUCTS as $name) {
            $caps[$name] = max(0, self::OTHER_CAP - ($sold[$name] ?? 0));
        }

        $counts = array_fill_keys(self::OTHER_PRODUCTS, 0);

        for ($left = min($units, array_sum($caps)), $turn = 0; $left > 0; $turn++) {
            $name = self::OTHER_PRODUCTS[$turn % count(self::OTHER_PRODUCTS)];

            if ($counts[$name] < $caps[$name]) {
                $counts[$name]++;
                $left--;
            }
        }

        while (($move = $this->bestMove($counts, $caps, $amount)) !== null) {
            $counts[$move[0]]--;
            $counts[$move[1]]++;
        }

        return $counts;
    }

    /**
     * @param  array<string, int>  $counts
     * @param  array<string, int>  $caps
     * @return array{string, string}|null
     */
    private function bestMove(array $counts, array $caps, int $amount): ?array
    {
        $total = array_sum(array_map(fn (string $name, int $quantity): int => $quantity * $this->prices[$name], array_keys($counts), $counts));
        $best = abs($amount - $total);
        $move = null;

        foreach ($counts as $from => $fromQuantity) {
            foreach ($counts as $to => $toQuantity) {
                if ($from === $to || $fromQuantity === 0 || $toQuantity >= $caps[$to]) {
                    continue;
                }

                $gap = abs($amount - ($total - $this->prices[$from] + $this->prices[$to]));

                if ($gap < $best) {
                    [$best, $move] = [$gap, [$from, $to]];
                }
            }
        }

        return $move;
    }
}
