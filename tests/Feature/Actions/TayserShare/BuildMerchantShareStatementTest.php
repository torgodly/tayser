<?php

declare(strict_types=1);

use App\Actions\Ledger\PostLedgerEvent;
use App\Actions\Ledger\ReverseJournalEntry;
use App\Actions\Ledger\TraceLedgerFigure;
use App\Actions\TayserShare\AccrueTayserShare;
use App\Actions\TayserShare\BuildMerchantShareStatement;
use App\Data\Ledger\Events\MerchantPaymentEvent;
use App\Data\TayserShare\ShareAccrualData;
use App\Enums\Identity\BankRole;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\TayserRole;
use App\Enums\Ledger\SaleType;
use App\Models\Merchant;
use App\Models\TayserOrganization;
use App\Support\Ledger\LedgerPostings;
use App\Support\Money\Lyd;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Tests\Support\FakeLedgerSource;

beforeEach(function (): void {
    $this->tayser = TayserOrganization::factory()->create();
    $this->merchant = Merchant::factory()->create(['trade_name' => 'الريادة للإلكترونيات', 'rate_bps' => 2000]);
    $this->owner = staffMember(MerchantRole::Owner, $this->merchant);
    $this->finance = staffMember(TayserRole::Finance, $this->tayser);
    $this->november = CarbonImmutable::parse('2026-11-01', 'Africa/Tripoli');
    $this->accrue = fn (SaleType $type, string $amount, string $at): mixed => AccrueTayserShare::run(new ShareAccrualData(
        $this->merchant, FakeLedgerSource::record(), $type, Lyd::of($amount), 2000, CarbonImmutable::parse($at, 'Africa/Tripoli'),
    ));
    $this->pay = fn (string $amount, string $at): array => PostLedgerEvent::run(LedgerPostings::merchantPaymentRecorded(new MerchantPaymentEvent(
        $this->merchant, $this->tayser, FakeLedgerSource::record(), Lyd::of($amount), CarbonImmutable::parse($at, 'Africa/Tripoli'),
    )));
    $this->statement = fn (?string $asOf = '2026-12-10 12:00', mixed $actor = null): mixed => BuildMerchantShareStatement::run(
        $actor ?? $this->finance, $this->merchant, $this->november, CarbonImmutable::parse((string) $asOf, 'Africa/Tripoli'),
    );
    $this->novemberExample = function (): void {
        foreach (['2026-11-25 09:00', '2026-11-26 09:00', '2026-11-28 09:00'] as $at) {
            ($this->accrue)(SaleType::Installment, '15,600.00', $at); // Transferred 46,800.00 in all.
        }
        foreach (range(1, 5) as $day) {
            ($this->accrue)(SaleType::Cash, '3,960.00', "2026-11-0{$day} 12:00"); // Cash 19,800.00 in all.
        }
    };
});

it('computes the November statement: due 9,600.00, paid 6,000.00, remaining 3,600.00 (rules.md §5)', function (): void {
    ($this->novemberExample)();
    ($this->pay)('6,000.00', '2026-12-03 10:00');

    $statement = ($this->statement)();

    expect($statement->charges->installmentBase->format())->toBe('46,800.00 د.ل')
        ->and($statement->charges->installmentShare->format())->toBe('7,800.00 د.ل')
        ->and($statement->charges->cashBase->format())->toBe('19,800.00 د.ل')
        ->and($statement->charges->cashShare->format())->toBe('1,800.00 د.ل')
        ->and($statement->due()->format())->toBe('9,600.00 د.ل')
        ->and($statement->paid->format())->toBe('6,000.00 د.ل')
        ->and($statement->remaining()->format())->toBe('3,600.00 د.ل')
        ->and($statement->overdueFromPreviousMonths->isZero())->toBeTrue()
        ->and($statement->hasNoDues())->toBeFalse();
});

it('is the same statement for the merchant owner, traced in the owner\'s own book', function (): void {
    ($this->novemberExample)();
    ($this->pay)('6,000.00', '2026-12-03 10:00');

    $statement = ($this->statement)(actor: $this->owner);
    $due = TraceLedgerFigure::run($this->owner, $statement->dueFigure);
    $paid = TraceLedgerFigure::run($this->owner, $statement->paidFigure);

    expect($statement->remaining()->format())->toBe('3,600.00 د.ل')
        ->and($statement->dueFigure->book->is($this->merchant))->toBeTrue()
        ->and($due->credit->format())->toBe('9,600.00 د.ل')
        ->and($due->lines->total())->toBe(8)
        ->and($paid->debit->format())->toBe('6,000.00 د.ل');
});

it('traces Tayser\'s due figure to the accrual entries behind it', function (): void {
    ($this->novemberExample)();

    $traced = TraceLedgerFigure::run($this->finance, ($this->statement)()->dueFigure);

    expect($traced->debit->format())->toBe('9,600.00 د.ل')
        ->and($traced->lines->total())->toBe(8)
        ->and($traced->lines->getCollection()->every(fn ($line): bool => $line->entry->source !== null))->toBeTrue();
});

it('settles the oldest month first and carries the rest as overdue', function (): void {
    ($this->accrue)(SaleType::Installment, '12,000.00', '2026-10-25 09:00'); // October: 2,000.00.
    ($this->novemberExample)();
    ($this->pay)('1,000.00', '2026-11-05 10:00');

    $statement = ($this->statement)();

    expect($statement->overdueFromPreviousMonths->format())->toBe('1,000.00 د.ل')
        ->and($statement->paid->isZero())->toBeTrue()
        ->and($statement->remaining()->format())->toBe('9,600.00 د.ل')
        ->and($statement->totalOutstanding()->format())->toBe('10,600.00 د.ل');
});

it('counts only payments made before the statement date, net of reversed ones', function (): void {
    ($this->novemberExample)();
    ($this->pay)('6,000.00', '2026-12-03 10:00');
    [, $tayserEntry] = ($this->pay)('1,000.00', '2026-12-04 10:00');
    ReverseJournalEntry::run($tayserEntry, 'لم يُعثر على التحويل');

    expect(($this->statement)('2026-12-01 00:00')->paid->isZero())->toBeTrue()
        ->and(($this->statement)()->paid->format())->toBe('6,000.00 د.ل');
});

it('keeps an overpayment as an unapplied credit', function (): void {
    ($this->novemberExample)();
    ($this->pay)('10,000.00', '2026-12-03 10:00');

    $statement = ($this->statement)();

    expect($statement->paid->format())->toBe('9,600.00 د.ل')
        ->and($statement->remaining()->isZero())->toBeTrue()
        ->and($statement->unappliedCredit->format())->toBe('400.00 د.ل');
});

it('rounds each month\'s share line once', function (): void {
    foreach (range(1, 3) as $day) {
        ($this->accrue)(SaleType::Installment, '100.01', "2026-11-1{$day} 09:00"); // 16.668 each.
    }

    expect(($this->statement)()->due()->dirham())->toBe(50_000);
});

it('shows no dues when nothing was collected', function (): void {
    $statement = ($this->statement)();

    expect($statement->hasNoDues())->toBeTrue()
        ->and($statement->due()->isZero())->toBeTrue()
        ->and($statement->paid->isZero())->toBeTrue();
});

it('is shown only to the merchant\'s finance staff and Tayser finance', function (): void {
    $branchManager = staffMember(MerchantRole::BranchManager, $this->merchant);

    expect(fn () => ($this->statement)(actor: $branchManager))->toThrow(fn (AuthorizationException $denied) => expect($denied->status())->toBeNull())
        ->and(fn () => ($this->statement)(actor: staffMember(TayserRole::Content, $this->tayser)))->toThrow(AuthorizationException::class)
        ->and(fn () => ($this->statement)(actor: staffMember(MerchantRole::Owner)))->toThrow(fn (AuthorizationException $denied) => expect($denied->status())->toBe(404))
        ->and(fn () => ($this->statement)(actor: staffMember(BankRole::Manager)))->toThrow(fn (AuthorizationException $denied) => expect($denied->status())->toBe(404))
        ->and(($this->statement)(actor: staffMember(TayserRole::GeneralManager, $this->tayser))->hasNoDues())->toBeTrue();
});

it('lets nobody trace another organization\'s figure', function (): void {
    $statement = ($this->statement)();

    TraceLedgerFigure::run($this->owner, $statement->dueFigure);
})->throws(AuthorizationException::class);
