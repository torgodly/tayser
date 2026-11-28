<?php

declare(strict_types=1);

use App\Actions\Ledger\OpenLedgerBook;
use App\Actions\Ledger\PostJournalEntry;
use App\Actions\Ledger\PostLedgerEvent;
use App\Data\Ledger\Events\InstallmentEvent;
use App\Data\Ledger\JournalEntryData;
use App\Data\Ledger\JournalLineData as Line;
use App\Enums\Ledger\LedgerAccountCode as A;
use App\Enums\Ledger\LedgerAccountType;
use App\Enums\Ledger\LedgerEventType;
use App\Exceptions\Ledger\AccountNotInBook;
use App\Exceptions\Ledger\UnbalancedJournalEntry;
use App\Models\Bank;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\LedgerAccount;
use App\Models\Merchant;
use App\Support\Ledger\LedgerPostings;
use App\Support\Money\Lyd;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\Support\FakeLedgerSource;

beforeEach(function (): void {
    $this->merchant = Merchant::factory()->create();
    $this->bank = Bank::factory()->create();
    $this->source = FakeLedgerSource::record('installment 1 of TS-10293');
    $this->entry = fn (array $lines, string $key = JournalEntryData::DEFAULT_KEY): JournalEntryData => new JournalEntryData(
        $this->merchant, LedgerEventType::Sale, $this->source, $lines, 'بيع', CarbonImmutable::parse('2026-11-03 10:00', 'Africa/Tripoli'), $key,
    );
});

describe('chart of accounts', function (): void {
    it('opens each book with its type\'s chart, once', function (): void {
        $merchantChart = OpenLedgerBook::run($this->merchant);
        OpenLedgerBook::run($this->merchant);

        expect(array_map(fn (LedgerAccount $account): string => $account->code->value, $merchantChart))->toBe(array_map(fn (A $code): string => $code->value, A::chartFor($this->merchant->organizationType())))
            ->and($this->merchant->ledgerAccounts()->count())->toBe(14)
            ->and(count(OpenLedgerBook::run($this->bank)))->toBe(6)
            ->and($merchantChart[0]->name_ar)->toBe('الصندوق (نقدية الفروع)')
            ->and($merchantChart[0]->name_en)->toBe('Cash on hand (branches)')
            ->and($merchantChart[0]->type)->toBe(LedgerAccountType::Asset);
    });

    it('classifies accounts by their code and keeps every code in one book only', function (): void {
        expect(A::TayserSharePayable->type())->toBe(LedgerAccountType::Liability)
            ->and(A::InstallmentShareRevenue->type())->toBe(LedgerAccountType::Revenue)
            ->and(A::MerchantRounding->type())->toBe(LedgerAccountType::Expense)
            ->and(collect(A::cases())->every(fn (A $code): bool => $code->label('ar') !== "ledger.accounts.{$code->value}"))->toBeTrue();
    });
});

describe('handle', function (): void {
    it('posts a balanced entry with its lines, counterparty and UTC time', function (): void {
        $customer = Merchant::factory()->create(); // Any model can be a counterparty.
        $entry = PostJournalEntry::run(($this->entry)([
            Line::debit(A::CustomerReceivables, Lyd::of('4,500.00'), $customer),
            Line::credit(A::UnearnedSales, Lyd::of('4,500.00')),
        ]));

        $lines = $entry->lines()->with(['account', 'counterparty'])->get();

        expect($entry->book->is($this->merchant))->toBeTrue()
            ->and($entry->source->is($this->source))->toBeTrue()
            ->and($entry->posted_at->toDateTimeString())->toBe('2026-11-03 08:00:00')
            ->and($entry->reference())->toBe(sprintf('JV-2026-%06d', $entry->id))
            ->and($lines->map(fn (JournalLine $line): array => [$line->account->code, $line->debit_amount, $line->credit_amount])->all())
            ->toBe([[A::CustomerReceivables, 4_500_000, 0], [A::UnearnedSales, 0, 4_500_000]])
            ->and($lines[0]->counterparty?->is($customer))->toBeTrue()
            ->and($lines[1]->counterparty_type)->toBeNull();
    });

    it('does nothing when the same event is posted again for the same source and key', function (): void {
        $lines = [Line::debit(A::CustomerReceivables, Lyd::of('10.00')), Line::credit(A::UnearnedSales, Lyd::of('10.00'))];
        $first = PostJournalEntry::run(($this->entry)($lines));
        $again = PostJournalEntry::run(($this->entry)($lines));
        $otherKey = PostJournalEntry::run(($this->entry)($lines, '2026-12'));

        expect($again->is($first))->toBeTrue()
            ->and($otherKey->is($first))->toBeFalse()
            ->and(JournalEntry::query()->count())->toBe(2)
            ->and(JournalLine::query()->count())->toBe(4);
    });

    it('refuses a replay of the same event and key with a different amount', function (): void {
        PostJournalEntry::run(($this->entry)([Line::debit(A::CustomerReceivables, Lyd::of('10.00')), Line::credit(A::UnearnedSales, Lyd::of('10.00'))]));

        PostJournalEntry::run(($this->entry)([Line::debit(A::CustomerReceivables, Lyd::of('11.00')), Line::credit(A::UnearnedSales, Lyd::of('11.00'))]));
    })->throws(LogicException::class);

    it('refuses entries that do not balance', function (array $lines): void {
        expect(fn () => PostJournalEntry::run(($this->entry)($lines)))->toThrow(UnbalancedJournalEntry::class)
            ->and(JournalEntry::query()->count())->toBe(0);
    })->with([
        'debits above credits' => fn () => [Line::debit(A::CustomerReceivables, Lyd::of('10.00')), Line::credit(A::UnearnedSales, Lyd::of('9.99'))],
        'a single line' => fn () => [new Line(A::CustomerReceivables, Lyd::of('10.00'), Lyd::of('10.00'))],
        'no lines' => fn () => [],
        'a two-sided line' => fn () => [new Line(A::CustomerReceivables, Lyd::of('5.00'), Lyd::of('5.00')), new Line(A::UnearnedSales, Lyd::of('5.00'), Lyd::of('5.00'))],
        'a zero line' => fn () => [Line::debit(A::CustomerReceivables, Lyd::zero()), Line::credit(A::UnearnedSales, Lyd::zero())],
        'a negative line' => fn () => [Line::debit(A::CustomerReceivables, Lyd::of('-5.00')), Line::credit(A::UnearnedSales, Lyd::of('-5.00'))],
    ]);

    it('refuses accounts from another book type\'s chart', function (): void {
        PostJournalEntry::run(($this->entry)([Line::debit(A::CustomerAccounts, Lyd::of('1.00')), Line::credit(A::UnearnedSales, Lyd::of('1.00'))]));
    })->throws(AccountNotInBook::class);
});

describe('immutability', function (): void {
    beforeEach(function (): void {
        $this->posted = PostJournalEntry::run(($this->entry)([Line::debit(A::CustomerReceivables, Lyd::of('10.00')), Line::credit(A::UnearnedSales, Lyd::of('10.00'))]));
    });

    it('refuses model updates and deletes of entries and lines', function (): void {
        $line = $this->posted->lines()->firstOrFail();

        expect(fn () => $this->posted->forceFill(['memo' => 'changed'])->save())->toThrow(LogicException::class)
            ->and(fn () => $this->posted->delete())->toThrow(LogicException::class)
            ->and(fn () => $line->forceFill(['debit_amount' => 1])->save())->toThrow(LogicException::class)
            ->and(fn () => $line->delete())->toThrow(LogicException::class);
    });

    it('refuses builder updates and deletes', function (): void {
        expect(fn () => JournalEntry::query()->update(['memo' => 'changed']))->toThrow(LogicException::class)
            ->and(fn () => JournalLine::query()->delete())->toThrow(LogicException::class);
    });

    it('refuses raw SQL updates and deletes through database triggers', function (string $sql): void {
        expect(fn () => DB::statement($sql))->toThrow(QueryException::class, 'append-only');
    })->with([
        'update entry' => "update journal_entries set memo = 'changed'",
        'delete entry' => 'delete from journal_entries',
        'update line' => 'update journal_lines set debit_amount = 1',
        'delete line' => 'delete from journal_lines',
    ]);
});

describe('PostLedgerEvent', function (): void {
    it('posts an event in every book it touches', function (): void {
        $event = new InstallmentEvent($this->merchant, $this->bank, $this->source, Lyd::of('375.00'), CarbonImmutable::now());
        [$merchantEntry, $bankEntry] = PostLedgerEvent::run(LedgerPostings::installmentDeducted($event));
        PostLedgerEvent::run(LedgerPostings::installmentDeducted($event));

        expect($merchantEntry->book_id)->toBe($this->merchant->id)
            ->and($bankEntry->book_id)->toBe($this->bank->id)
            ->and(JournalEntry::query()->count())->toBe(2);
    });

    it('posts nothing when one of the event\'s entries is refused', function (): void {
        $valid = ($this->entry)([Line::debit(A::CustomerReceivables, Lyd::of('1.00')), Line::credit(A::UnearnedSales, Lyd::of('1.00'))]);
        $invalid = ($this->entry)([Line::debit(A::CustomerReceivables, Lyd::of('1.00'))], 'other');

        expect(fn () => PostLedgerEvent::run([$valid, $invalid]))->toThrow(UnbalancedJournalEntry::class)
            ->and(JournalEntry::query()->count())->toBe(0);
    });
});
