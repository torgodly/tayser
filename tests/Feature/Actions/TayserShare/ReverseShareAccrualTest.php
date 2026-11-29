<?php

declare(strict_types=1);

use App\Actions\TayserShare\AccrueTayserShare;
use App\Actions\TayserShare\BuildMerchantShareStatement;
use App\Actions\TayserShare\ReverseShareAccrual;
use App\Contracts\TayserShare\ShareCharges;
use App\Data\TayserShare\ShareAccrualData;
use App\Enums\Identity\TayserRole;
use App\Enums\Ledger\LedgerEventType;
use App\Enums\Ledger\SaleType;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\Merchant;
use App\Models\ShareAccrual;
use App\Models\ShareAccrualReversal;
use App\Models\TayserOrganization;
use App\Support\Money\Lyd;
use Carbon\CarbonImmutable;
use Tests\Support\FakeLedgerSource;

beforeEach(function (): void {
    $this->tayser = TayserOrganization::factory()->create();
    $this->merchant = Merchant::factory()->create(['rate_bps' => 2000]);
    $this->finance = staffMember(TayserRole::Finance, $this->tayser);
    $this->accrue = fn (string $amount, ?FakeLedgerSource $source = null, int $rateBps = 2000): ShareAccrual => AccrueTayserShare::run(new ShareAccrualData(
        $this->merchant, $source ?? FakeLedgerSource::record(), SaleType::Installment, Lyd::of($amount), $rateBps, CarbonImmutable::parse('2026-11-25 09:00', 'Africa/Tripoli'),
    ));
});

it('reverses the accrual in both books and marks it reversed, once (QA M6)', function (): void {
    $accrual = ($this->accrue)('375.00');

    $reversal = ReverseShareAccrual::run($accrual, 'Transfer returned by the bank', $this->finance);
    $again = ReverseShareAccrual::run($accrual->refresh(), 'Again');

    $reversals = JournalEntry::query()->where('event_type', LedgerEventType::Reversal)->get();
    expect($again->is($reversal))->toBeTrue()
        ->and($accrual->refresh()->isReversed())->toBeTrue()
        ->and($reversal->reason)->toBe('Transfer returned by the bank')
        ->and($reversal->reversed_by_id)->toBe($this->finance->id)
        ->and(ShareAccrualReversal::query()->count())->toBe(1)
        ->and($reversals)->toHaveCount(2)
        ->and($reversals->pluck('book_id')->sort()->values()->all())->toBe(collect([$this->merchant->id, $this->tayser->id])->sort()->values()->all())
        ->and((int) JournalLine::query()->sum('debit_amount'))->toBe((int) JournalLine::query()->sum('credit_amount'));
});

it('leaves a reversed accrual out of the monthly charges and the statement (QA M6)', function (): void {
    ($this->accrue)('375.00');
    $reversed = ($this->accrue)('600.00');
    ReverseShareAccrual::run($reversed, 'Transfer returned by the bank');

    $months = app(ShareCharges::class)->monthlyUpTo($this->merchant, CarbonImmutable::parse('2026-11-01', 'Africa/Tripoli'));
    $statement = BuildMerchantShareStatement::run($this->finance, $this->merchant, CarbonImmutable::parse('2026-11-01', 'Africa/Tripoli'), CarbonImmutable::parse('2026-12-10', 'Africa/Tripoli'));

    expect($months)->toHaveCount(1)
        ->and($months[0]->installmentBase->equals(Lyd::of('375')))->toBeTrue()
        ->and($months[0]->installmentShare->equals(Lyd::of('62.50')))->toBeTrue()
        ->and($statement->due()->format())->toBe('62.50 د.ل');
});

it('refuses to replay an accrual for the same source with different terms (QA L1)', function (): void {
    $source = FakeLedgerSource::record();
    ($this->accrue)('375.00', $source);

    expect(($this->accrue)('375.00', $source)->base_amount)->toBe(375_000)
        ->and(fn () => ($this->accrue)('400.00', $source))->toThrow(LogicException::class)
        ->and(fn () => ($this->accrue)('375.00', $source, 1500))->toThrow(LogicException::class)
        ->and(ShareAccrual::query()->count())->toBe(1);
});
