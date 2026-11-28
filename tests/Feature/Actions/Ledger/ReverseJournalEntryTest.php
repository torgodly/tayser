<?php

declare(strict_types=1);

use App\Actions\Ledger\PostJournalEntry;
use App\Actions\Ledger\ReverseJournalEntry;
use App\Data\Ledger\JournalEntryData;
use App\Data\Ledger\JournalLineData as Line;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\BankRole;
use App\Enums\Ledger\LedgerAccountCode as A;
use App\Enums\Ledger\LedgerEventType;
use App\Exceptions\Ledger\ReversalCannotBeReversed;
use App\Models\AuditEntry;
use App\Models\Bank;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Support\Money\Lyd;
use Carbon\CarbonImmutable;
use Tests\Support\FakeLedgerSource;

beforeEach(function (): void {
    $this->bank = Bank::factory()->create();
    $this->customer = FakeLedgerSource::record('customer');
    $this->original = PostJournalEntry::run(new JournalEntryData(
        $this->bank, LedgerEventType::InstallmentDeducted, FakeLedgerSource::record('installment'), [
            Line::debit(A::CustomerAccounts, Lyd::of('375.00'), $this->customer, 'خصم قسط'),
            Line::credit(A::DeductionClearing, Lyd::of('375.00')),
        ], 'خصم قسط', CarbonImmutable::parse('2026-11-25 07:00', 'UTC'),
    ));
});

it('posts a mirror entry that swaps every side, keeps counterparties and names the original', function (): void {
    $reversal = ReverseJournalEntry::run($this->original, 'خصم مكرر');
    $lines = $reversal->lines()->with(['account', 'counterparty'])->get();

    expect($reversal->event_type)->toBe(LedgerEventType::Reversal)
        ->and($reversal->reversal_of_id)->toBe($this->original->id)
        ->and($reversal->source?->is($this->original))->toBeTrue()
        ->and($reversal->memo)->toBe('خصم مكرر')
        ->and($lines->map(fn (JournalLine $line): array => [$line->account->code, $line->debit_amount, $line->credit_amount, $line->description])->all())
        ->toBe([[A::CustomerAccounts, 0, 375_000, 'خصم قسط'], [A::DeductionClearing, 375_000, 0, null]])
        ->and($lines[0]->counterparty?->is($this->customer))->toBeTrue()
        ->and($this->original->reversal()->first()?->is($reversal))->toBeTrue();
});

it('nets every account of the pair back to zero', function (): void {
    ReverseJournalEntry::run($this->original, 'خصم مكرر');

    $net = JournalLine::query()->selectRaw('ledger_account_id, sum(debit_amount) - sum(credit_amount) as net')
        ->groupBy('ledger_account_id')->pluck('net')->map(fn (mixed $net): int => (int) $net)->all();

    expect($net)->toBe([0, 0]);
});

it('reverses an entry at most once: asking again returns the same reversal', function (): void {
    $first = ReverseJournalEntry::run($this->original, 'خصم مكرر');
    $again = ReverseJournalEntry::run($this->original, 'خصم مكرر');

    expect($again->is($first))->toBeTrue()
        ->and(JournalEntry::query()->count())->toBe(2);
});

it('never reverses a reversal', function (): void {
    $reversal = ReverseJournalEntry::run($this->original, 'خصم مكرر');

    ReverseJournalEntry::run($reversal, 'again');
})->throws(ReversalCannotBeReversed::class);

it('audits a reversal made by a person, and not a system one', function (): void {
    $manager = staffMember(BankRole::Manager, $this->bank);
    $reversal = ReverseJournalEntry::run($this->original, 'خصم مكرر', $manager);

    $entry = AuditEntry::query()->where('event', AuditEvent::JournalEntryReversed->value)->sole();

    expect($entry->causer_id)->toBe($manager->id)
        ->and($entry->subject_id)->toBe($reversal->id)
        ->and($entry->organization_id)->toBe($this->bank->id)
        ->and($entry->properties->all())->toMatchArray(['reason' => 'خصم مكرر']);

    $systemOriginal = PostJournalEntry::run(new JournalEntryData(
        $this->bank, LedgerEventType::DeductionFailed, FakeLedgerSource::record('other'), [
            Line::debit(A::InstallmentsInArrears, Lyd::of('1.00')), Line::credit(A::ArrearsContra, Lyd::of('1.00')),
        ], 'فشل', CarbonImmutable::now(),
    ));
    ReverseJournalEntry::run($systemOriginal, 'إلغاء الطلب');

    expect(AuditEntry::query()->where('event', AuditEvent::JournalEntryReversed->value)->count())->toBe(1);
});
