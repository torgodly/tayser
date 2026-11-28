<?php

declare(strict_types=1);

use App\Actions\TayserShare\AccrueTayserShare;
use App\Data\TayserShare\ShareAccrualData;
use App\Enums\Ledger\LedgerAccountCode as A;
use App\Enums\Ledger\LedgerEventType;
use App\Enums\Ledger\SaleType;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\Merchant;
use App\Models\ShareAccrual;
use App\Models\TayserOrganization;
use App\Support\Money\Lyd;
use Carbon\CarbonImmutable;
use Tests\Support\FakeLedgerSource;

beforeEach(function (): void {
    $this->tayser = TayserOrganization::factory()->create();
    $this->merchant = Merchant::factory()->create(['rate_bps' => 2000]);
    $this->accrue = fn (SaleType $type, string $amount, int $rateBps = 2000, ?FakeLedgerSource $source = null, string $at = '2026-11-25 08:00'): ShareAccrual => AccrueTayserShare::run(
        new ShareAccrualData($this->merchant, $source ?? FakeLedgerSource::record(), $type, Lyd::of($amount), $rateBps, CarbonImmutable::parse($at, 'UTC')),
    );
});

it('accrues 62.50 on a transferred 375.00 installment at p = 20% (ADR 0002)', function (): void {
    $accrual = ($this->accrue)(SaleType::Installment, '375.00');

    expect($accrual->share()->format())->toBe('62.50 د.ل')
        ->and($accrual->base()->minus($accrual->share())->format())->toBe('312.50 د.ل')
        ->and($accrual->rate_bps)->toBe(2000)
        ->and($accrual->merchant_id)->toBe($this->merchant->id);
});

it('accrues 360.00 on a delivered 3,960.00 cash sale at p/2', function (): void {
    expect(($this->accrue)(SaleType::Cash, '3,960.00')->share()->format())->toBe('360.00 د.ل');
});

it('keeps full dirham precision, rounded half-up to one dirham', function (string $amount, int $rateBps, SaleType $type, int $share): void {
    expect(($this->accrue)($type, $amount, $rateBps)->share_amount)->toBe($share);
})->with([
    '100.00 at 15%: 13.0434…' => ['100.00', 1500, SaleType::Installment, 13_043],
    '333.33 at 20%: 55.555 exactly' => ['333.33', 2000, SaleType::Installment, 55_555],
    '100.01 at 20%: 16.6683…' => ['100.01', 2000, SaleType::Installment, 16_668],
    '1,000.00 cash at 15%: 69.7674…' => ['1,000.00', 1500, SaleType::Cash, 69_767],
]);

it('posts the accrual to the merchant\'s and Tayser\'s books', function (): void {
    $accrual = ($this->accrue)(SaleType::Installment, '375.00');
    $entries = JournalEntry::query()->with('lines.account')->orderBy('id')->get();

    $lines = $entries->map(fn (JournalEntry $entry): array => [
        $entry->book_id,
        $entry->lines->map(fn (JournalLine $line): array => [$line->account->code, $line->debit_amount, $line->credit_amount])->all(),
    ])->all();

    expect($entries->every(fn (JournalEntry $entry): bool => $entry->event_type === LedgerEventType::ShareAccrued && $entry->source_id === $accrual->id))->toBeTrue()
        ->and($lines)->toBe([
            [$this->merchant->id, [[A::TayserShareExpense, 62_500, 0], [A::AccruedTayserShare, 0, 62_500]]],
            [$this->tayser->id, [[A::UnbilledShareReceivable, 62_500, 0], [A::InstallmentShareRevenue, 0, 62_500]]],
        ]);
});

it('accrues once per source: calling again returns the accrual and posts nothing', function (): void {
    $source = FakeLedgerSource::record();
    $first = ($this->accrue)(SaleType::Installment, '375.00', source: $source);
    $again = ($this->accrue)(SaleType::Installment, '375.00', source: $source);

    expect($again->is($first))->toBeTrue()
        ->and(ShareAccrual::query()->count())->toBe(1)
        ->and(JournalEntry::query()->count())->toBe(2);
});

it('dates the accrual on the Tripoli calendar', function (): void {
    // 23:30 UTC on 30 November is 01:30 on 1 December in Tripoli.
    $accrual = ($this->accrue)(SaleType::Installment, '375.00', at: '2026-11-30 23:30');

    expect($accrual->accrued_on->toDateString())->toBe('2026-12-01')
        ->and($accrual->accrued_at->toDateTimeString())->toBe('2026-11-30 23:30:00');
});

it('refuses a zero or negative base', function (string $amount): void {
    expect(fn () => ($this->accrue)(SaleType::Installment, $amount))->toThrow(InvalidArgumentException::class)
        ->and(ShareAccrual::query()->count())->toBe(0);
})->with(['0.00', '-375.00']);

it('is append-only', function (): void {
    $accrual = ($this->accrue)(SaleType::Installment, '375.00');

    expect(fn () => $accrual->forceFill(['share_amount' => 1])->save())->toThrow(LogicException::class)
        ->and(fn () => ShareAccrual::query()->delete())->toThrow(LogicException::class);
});
