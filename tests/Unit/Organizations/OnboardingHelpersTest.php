<?php

declare(strict_types=1);

use App\Support\Organizations\RatePercent;
use App\Support\Organizations\ReviewDeadline;
use App\Support\Text\ArabicName;
use App\Support\Transfers\Iban;
use Carbon\CarbonImmutable;

it('builds and checks Libyan IBANs with the mod-97 digits', function (): void {
    $iban = Iban::fromBasicAccount('002001000000012345678');

    expect(strlen($iban))->toBe(25)
        ->and(Iban::isValid($iban))->toBeTrue()
        ->and(Iban::isValid('LY'.substr($iban, 2, 2).'002001000000012345679'))->toBeFalse()
        ->and(Iban::normalise('ly'.substr($iban, 2, 6).' '.substr($iban, 8)))->toBe($iban)
        ->and(Iban::isValid('LY00123'))->toBeFalse()
        ->and(Iban::mask(Iban::lastFour($iban)))->toBe('••• 5678');
});

it('compares holder names the way they are written in Arabic', function (): void {
    expect(ArabicName::same('شركة الريادة للإلكترونيات', 'الريادة  للالكترونيات'))->toBeTrue()
        ->and(ArabicName::same('مؤسسة النور', 'مؤسسه النور'))->toBeTrue()
        ->and(ArabicName::same('شركة الريادة', 'محمد علي'))->toBeFalse()
        ->and(ArabicName::same('', ''))->toBeFalse();
});

it('gives Tayser two business days in Tripoli, skipping Friday and Saturday', function (string $submitted, string $due): void {
    expect(ReviewDeadline::after(CarbonImmutable::parse($submitted, 'Africa/Tripoli'))->setTimezone('Africa/Tripoli')->toDateTimeString())->toBe($due);
})->with([
    'Sunday' => ['2026-11-29 10:00', '2026-12-01 10:00:00'],
    'Wednesday' => ['2026-11-25 10:00', '2026-11-29 10:00:00'],
    'Thursday' => ['2026-11-26 10:00', '2026-11-30 10:00:00'],
]);

it('writes rates as percentages', function (): void {
    expect(RatePercent::format(2000))->toBe('20%')
        ->and(RatePercent::format(1850))->toBe('18.5%')
        ->and(RatePercent::format(1805))->toBe('18.05%');
});
