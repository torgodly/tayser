<?php

declare(strict_types=1);

use App\Enums\Plans\PlanDuration;
use App\Support\Money\Lyd;
use App\Support\Money\Rate;

$p = fn (): Rate => Rate::ofBasisPoints(2000);

describe('ADR 0002 worked examples', function () use ($p): void {
    it('prices a 3,750.00 installment item at 4,500.00 as 12 × 375.00, with 62.50 share and 312.50 net', function () use ($p): void {
        $customerPrice = Lyd::of('3,750.00')->withMarkup($p());
        $schedule = $customerPrice->installments(PlanDuration::TwelveMonths);
        $share = $schedule[0]->shareAt($p());

        expect($customerPrice->format())->toBe('4,500.00 د.ل')
            ->and($schedule)->toHaveCount(12)
            ->and(array_map(fn (Lyd $installment): int => $installment->dirham(), $schedule))->each->toBe(375_000)
            ->and($share->format())->toBe('62.50 د.ل')
            ->and($share->dirham())->toBe(62_500)
            ->and($schedule[0]->minus($share)->format())->toBe('312.50 د.ل');
    });

    it('prices a 3,600.00 cash item at 3,960.00 with a 360.00 share', function () use ($p): void {
        $cashPrice = Lyd::of('3600.00')->withMarkup($p()->half());

        expect($cashPrice->format())->toBe('3,960.00 د.ل')
            ->and($cashPrice->shareAt($p()->half())->format())->toBe('360.00 د.ل');
    });

    it('computes the November statement: 7,800.00 + 1,800.00 due 9,600.00, 3,600.00 remaining after 6,000.00', function () use ($p): void {
        $installmentShare = Lyd::of('46800.00')->shareAt($p());
        $cashShare = Lyd::of('19800.00')->shareAt($p()->half());
        $due = Lyd::sum($installmentShare, $cashShare);

        expect($installmentShare->format())->toBe('7,800.00 د.ل')
            ->and($cashShare->format())->toBe('1,800.00 د.ل')
            ->and($due->format())->toBe('9,600.00 د.ل')
            ->and($due->minus(Lyd::of('6000.00'))->format())->toBe('3,600.00 د.ل');
    });

    it('accepts a 405.00 order against 412.00 available (2,400.00 × 33% − 380.00)', function (): void {
        $available = Lyd::of('2400.00')->portion(Rate::ofBasisPoints(3300))->minus(Lyd::of('380.00'));
        $order = Lyd::of('375.00')->plus(Lyd::of('30.00'));

        expect(Lyd::of('2400.00')->portion(Rate::ofBasisPoints(3300))->format())->toBe('792.00 د.ل')
            ->and($available->format())->toBe('412.00 د.ل')
            ->and($order->format())->toBe('405.00 د.ل')
            ->and($order->isLessThanOrEqualTo($available))->toBeTrue();
    });
});

describe('rounding', function () use ($p): void {
    it('rounds customer prices half-up to 2 decimals', function (string $merchantPrice, int $bps, string $expected): void {
        expect(Lyd::of($merchantPrice)->withMarkup(Rate::ofBasisPoints($bps))->toDecimalString())->toBe($expected);
    })->with([
        'exact' => ['100.00', 2000, '120.000'],
        'half rounds up' => ['0.125', 2000, '0.150'],
        'just under half rounds down' => ['10.004', 1000, '11.000'],
        'odd basis points' => ['999.99', 1999, '1199.890'],
    ]);

    it('refuses to split non-positive, off-grid or too-small totals (L1)', function (int $dirham, PlanDuration $duration): void {
        Lyd::ofDirham($dirham)->installments($duration);
    })->with([
        '60 dirham over 12 months' => [60, PlanDuration::TwelveMonths],
        '4500.005 over 3 months' => [4_500_005, PlanDuration::ThreeMonths],
        'zero' => [0, PlanDuration::ThreeMonths],
        'negative' => [-3_000, PlanDuration::ThreeMonths],
    ])->throws(InvalidArgumentException::class);

    it('lets the last installment absorb the remainder', function (): void {
        $schedule = Lyd::of('1000.00')->installments(PlanDuration::ThreeMonths);

        expect(array_map(fn (Lyd $installment): string => $installment->format(), $schedule))
            ->toBe(['333.33 د.ل', '333.33 د.ل', '333.34 د.ل']);
    });

    it('keeps shares to the dirham and rounds them half-up', function () use ($p): void {
        expect(Lyd::of('1.003')->shareAt($p())->dirham())->toBe(167)
            ->and(Lyd::of('0.003')->shareAt($p())->dirham())->toBe(1);
    });

    it('rounds limit portions down so a limit never exceeds its policy', function (): void {
        expect(Lyd::ofDirham(1001)->portion(Rate::ofBasisPoints(3300))->dirham())->toBe(330);
    });

    it('derives the exact cash rate p/2 even for odd basis points', function (): void {
        expect(Rate::ofBasisPoints(1999)->half()->fraction()->toString())->toBe('1999/20000');
    });
});

describe('values', function (): void {
    it('parses amounts with grouping and up to 3 decimals', function (): void {
        expect(Lyd::of('3,750')->dirham())->toBe(3_750_000)
            ->and(Lyd::of('0.5')->dirham())->toBe(500)
            ->and(Lyd::of('-1.234')->dirham())->toBe(-1234);
    });

    it('refuses amounts it cannot represent exactly', function (string $amount): void {
        Lyd::of($amount);
    })->with(['1.2345', 'abc', '', '1e3'])->throws(InvalidArgumentException::class);

    it('accepts commas only as thousands separators (L2)', function (string $amount): void {
        Lyd::of($amount);
    })->with(['1,5', '1,50', '12,34.5', ',100', '1,000,00', '1000,000'])->throws(InvalidArgumentException::class);

    it('reads grouped thousands correctly', function (string $amount, int $dirham): void {
        expect(Lyd::of($amount)->dirham())->toBe($dirham);
    })->with([['1,000', 1_000_000], ['12,345,678.9', 12_345_678_900], ['-1,000.5', -1_000_500], ['999', 999_000]]);

    it('refuses rates outside 0–100%', function (int $bps): void {
        Rate::ofBasisPoints($bps);
    })->with([-1, 10_001])->throws(InvalidArgumentException::class);

    it('formats with grouped thousands, 2 decimals, Latin digits and the dinar suffix', function (int $dirham, string $expected): void {
        expect(Lyd::ofDirham($dirham)->format())->toBe($expected);
    })->with([
        [4_500_000, '4,500.00 د.ل'],
        [0, '0.00 د.ل'],
        [1_234_567_890, '1,234,567.89 د.ل'],
        [-1_234_567, '-1,234.57 د.ل'],
        [5, '0.01 د.ل'],
    ]);

    it('compares and serializes as dirham', function (): void {
        expect(Lyd::of('1')->isGreaterThan(Lyd::of('0.999')))->toBeTrue()
            ->and(Lyd::of('1')->equals(Lyd::ofDirham(1000)))->toBeTrue()
            ->and(Lyd::zero()->isZero())->toBeTrue()
            ->and(Lyd::of('-1')->isNegative())->toBeTrue()
            ->and(json_encode(['amount' => Lyd::of('4500')]))->toBe('{"amount":4500000}');
    });
});
