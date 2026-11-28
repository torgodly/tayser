<?php

declare(strict_types=1);

use App\Enums\Plans\PlanDuration;
use App\Support\Money\Lyd;
use App\Support\Money\Rate;

/**
 * Property-style checks over many deterministic pseudo-random inputs (seeded, so failures
 * reproduce): the invariants must hold for every price, rate and plan length.
 */
function moneySamples(int $count): array
{
    mt_srand(20261128);
    $samples = [];

    for ($i = 0; $i < $count; $i++) {
        $samples[] = [mt_rand(1, 50_000_000), mt_rand(0, 10_000)];
    }

    return $samples;
}

it('builds schedules that always sum exactly to the customer price', function (): void {
    foreach (moneySamples(400) as [$dirham, $bps]) {
        $price = Lyd::ofDirham($dirham)->withMarkup(Rate::ofBasisPoints($bps));

        foreach (PlanDuration::cases() as $duration) {
            $schedule = $price->installments($duration);

            expect($schedule)->toHaveCount($duration->value)
                ->and(Lyd::sum(...$schedule)->equals($price))->toBeTrue("{$dirham} @ {$bps} over {$duration->value}")
                ->and(abs($schedule[$duration->value - 1]->dirham() - $schedule[0]->dirham()))
                ->toBeLessThanOrEqual(5 * $duration->value, 'the last installment differs by at most the rounding residue');
        }
    }
});

it('never gives Tayser a share above the amount, or a negative one', function (): void {
    foreach (moneySamples(400) as [$dirham, $bps]) {
        $amount = Lyd::ofDirham($dirham);

        foreach ([Rate::ofBasisPoints($bps), Rate::ofBasisPoints($bps)->half()] as $rate) {
            $share = $amount->shareAt($rate);

            expect($share->isNegative())->toBeFalse()
                ->and($share->isLessThanOrEqualTo($amount))->toBeTrue("share of {$dirham} @ {$bps}")
                ->and($share->dirham())->toBeLessThanOrEqual(intdiv($dirham, 2) + 1, 'p ≤ 100% keeps the share ≤ half');
        }
    }
});

it('round-trips the markup: share plus merchant net equals the customer price', function (): void {
    foreach (moneySamples(400) as [$dirham, $bps]) {
        $customer = Lyd::ofDirham($dirham)->withMarkup(Rate::ofBasisPoints($bps));
        $share = $customer->shareAt(Rate::ofBasisPoints($bps));

        expect($share->plus($customer->minus($share))->equals($customer))->toBeTrue()
            ->and(abs($customer->minus($share)->dirham() - $dirham))->toBeLessThanOrEqual(5, 'net is the merchant price up to rounding');
    }
});

it('only produces customer prices on the 10-dirham grid', function (): void {
    foreach (moneySamples(400) as [$dirham, $bps]) {
        expect(Lyd::ofDirham($dirham)->withMarkup(Rate::ofBasisPoints($bps))->dirham() % 10)->toBe(0);
    }
});
