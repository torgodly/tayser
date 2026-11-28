<?php

declare(strict_types=1);

use App\Actions\Governance\CancelApproval;
use App\Actions\Governance\DecideApproval;
use App\Actions\Ledger\PostJournalEntry;
use App\Actions\Ledger\ProposeLedgerAdjustment;
use App\Actions\Ledger\ReverseJournalEntry;
use App\Data\Ledger\JournalEntryData;
use App\Data\Ledger\JournalLineData as Line;
use App\Data\Ledger\LedgerAdjustmentChange;
use App\Enums\Governance\ApprovalDecision;
use App\Enums\Governance\ApprovalStatus;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\BankRole;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\TayserRole;
use App\Enums\Ledger\LedgerAccountCode as A;
use App\Enums\Ledger\LedgerEventType;
use App\Exceptions\Governance\SelfApprovalNotAllowed;
use App\Exceptions\Ledger\AccountNotInBook;
use App\Exceptions\Ledger\AdjustmentEntryNotFound;
use App\Exceptions\Ledger\AdjustmentReasonRequired;
use App\Exceptions\Ledger\EntryAlreadyReversed;
use App\Exceptions\Ledger\UnbalancedJournalEntry;
use App\Models\AuditEntry;
use App\Models\Bank;
use App\Models\JournalEntry;
use App\Models\LedgerAdjustment;
use App\Models\TayserOrganization;
use App\Support\Money\Lyd;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Tests\Support\FakeLedgerSource;

/** The B-8.1 example: 850.00 of a partial deduction returned to the customers. */
function refundAdjustment(int $debit = 850_000, int $credit = 850_000, string $creditAccount = '2201'): LedgerAdjustmentChange
{
    return new LedgerAdjustmentChange('رد خصم جزئي للزبائن', [
        ['account' => '2202', 'debit' => $debit, 'credit' => 0, 'description' => 'أقساط تحت التحصيل'],
        ['account' => $creditAccount, 'debit' => 0, 'credit' => $credit, 'description' => 'حسابات الزبائن'],
    ]);
}

beforeEach(function (): void {
    TayserOrganization::factory()->create();
    $this->bank = Bank::factory()->create();
    $this->officer = staffMember(BankRole::CollectionOfficer, $this->bank);
    $this->manager = staffMember(BankRole::Manager, $this->bank);
});

it('posts nothing until a second person approves, then posts the lines in the approver\'s name', function (): void {
    $request = ProposeLedgerAdjustment::run($this->officer, refundAdjustment(), 'خصم جزئي يُعتبر فاشلاً', 'DED-2026-11-C');

    expect($request->status)->toBe(ApprovalStatus::Pending)
        ->and($request->subject)->toBeInstanceOf(LedgerAdjustment::class)
        ->and($request->approverOrganization->is($this->bank))->toBeTrue()
        ->and(JournalEntry::query()->count())->toBe(0);

    DecideApproval::run($this->manager, $request, ApprovalDecision::Approve);
    $entry = JournalEntry::query()->with('lines')->sole();

    expect($entry->event_type)->toBe(LedgerEventType::ManualAdjustment)
        ->and($entry->source?->is($request->subject))->toBeTrue()
        ->and($entry->posted_by_id)->toBe($this->manager->id)
        ->and($entry->lines->sum('debit_amount'))->toBe(850_000)
        ->and($entry->lines->sum('credit_amount'))->toBe(850_000)
        ->and(AuditEntry::query()->where('event', AuditEvent::LedgerAdjustmentPosted->value)->sole()->properties->all())
        ->toMatchArray(['reason' => 'خصم جزئي يُعتبر فاشلاً']);
});

it('lets several adjustments wait for approval at once', function (): void {
    ProposeLedgerAdjustment::run($this->officer, refundAdjustment(), 'الأول');
    ProposeLedgerAdjustment::run($this->officer, refundAdjustment(100_000, 100_000), 'الثاني');

    expect(LedgerAdjustment::query()->count())->toBe(2);
});

it('blocks self-approval; the maker can only withdraw', function (): void {
    $request = ProposeLedgerAdjustment::run($this->manager, refundAdjustment(), 'تسوية');

    expect(fn () => DecideApproval::run($this->manager, $request, ApprovalDecision::Approve))->toThrow(SelfApprovalNotAllowed::class)
        ->and(CancelApproval::run($this->manager, $request)->status)->toBe(ApprovalStatus::Cancelled)
        ->and(JournalEntry::query()->count())->toBe(0);
});

it('posts nothing when the checker rejects', function (): void {
    $request = ProposeLedgerAdjustment::run($this->officer, refundAdjustment(), 'تسوية');
    DecideApproval::run($this->manager, $request, ApprovalDecision::Reject, 'المرجع غلط');

    expect(JournalEntry::query()->count())->toBe(0);
});

it('requires a reason', function (): void {
    ProposeLedgerAdjustment::run($this->officer, refundAdjustment(), '   ');
})->throws(AdjustmentReasonRequired::class);

it('refuses unbalanced lines and accounts from another chart at proposal time', function (LedgerAdjustmentChange $change, string $refusal): void {
    expect(fn () => ProposeLedgerAdjustment::run($this->officer, $change, 'تسوية'))->toThrow($refusal)
        ->and(LedgerAdjustment::query()->count())->toBe(0);
})->with([
    'unbalanced' => fn () => [refundAdjustment(850_000, 800_000), UnbalancedJournalEntry::class],
    'merchant account' => fn () => [refundAdjustment(creditAccount: '1111'), AccountNotInBook::class],
    'unknown account' => fn () => [refundAdjustment(creditAccount: '9999'), AccountNotInBook::class],
]);

it('refuses makers and checkers without the bank accounting permissions', function (): void {
    $activation = staffMember(BankRole::ActivationOfficer, $this->bank);

    expect(fn () => ProposeLedgerAdjustment::run($activation, refundAdjustment(), 'تسوية'))->toThrow(AuthorizationException::class);

    $request = ProposeLedgerAdjustment::run($this->officer, refundAdjustment(), 'تسوية');

    expect(fn () => DecideApproval::run(staffMember(BankRole::CollectionOfficer, $this->bank), $request, ApprovalDecision::Approve))->toThrow(AuthorizationException::class)
        ->and(fn () => DecideApproval::run(staffMember(BankRole::Manager), $request, ApprovalDecision::Approve))
        ->toThrow(fn (AuthorizationException $denied) => expect($denied->status())->toBe(404));
});

it('gives merchant books automatic entries only', function (): void {
    ProposeLedgerAdjustment::run(staffMember(MerchantRole::Owner), new LedgerAdjustmentChange('x', [
        ['account' => '1101', 'debit' => 1000, 'credit' => 0, 'description' => null],
        ['account' => '1102', 'debit' => 0, 'credit' => 1000, 'description' => null],
    ]), 'تسوية');
})->throws(AuthorizationException::class);

it('runs Tayser adjustments from finance to the general manager', function (): void {
    $tayser = TayserOrganization::current();
    $change = new LedgerAdjustmentChange('تسوية فرق تقريب', [
        ['account' => '4319', 'debit' => 10, 'credit' => 0, 'description' => null],
        ['account' => '1312', 'debit' => 0, 'credit' => 10, 'description' => null],
    ]);
    $request = ProposeLedgerAdjustment::run(staffMember(TayserRole::Finance, $tayser), $change, 'فرق تقريب');

    expect(fn () => DecideApproval::run(staffMember(TayserRole::Finance, $tayser), $request, ApprovalDecision::Approve))->toThrow(AuthorizationException::class)
        ->and(DecideApproval::run(staffMember(TayserRole::GeneralManager, $tayser), $request, ApprovalDecision::Approve)->status)->toBe(ApprovalStatus::Approved)
        ->and($tayser->journalEntries()->count())->toBe(1);
});

describe('reversing through an adjustment', function (): void {
    beforeEach(function (): void {
        $this->posted = PostJournalEntry::run(new JournalEntryData($this->bank, LedgerEventType::InstallmentDeducted, FakeLedgerSource::record(), [
            Line::debit(A::CustomerAccounts, Lyd::of('375.00')), Line::credit(A::DeductionClearing, Lyd::of('375.00')),
        ], 'خصم قسط', CarbonImmutable::now()));
    });

    it('reverses the named entry once approved', function (): void {
        $request = ProposeLedgerAdjustment::run($this->officer, new LedgerAdjustmentChange('خصم مكرر', [], $this->posted->public_id), 'خصم مرتين');
        DecideApproval::run($this->manager, $request, ApprovalDecision::Approve);

        expect($this->posted->reversal()->sole()->posted_by_id)->toBe($this->manager->id);
    });

    it('refuses an entry that is already reversed, of another book, or with extra lines', function (): void {
        $otherBank = PostJournalEntry::run(new JournalEntryData(Bank::factory()->create(), LedgerEventType::InstallmentDeducted, FakeLedgerSource::record(), [
            Line::debit(A::CustomerAccounts, Lyd::of('1.00')), Line::credit(A::DeductionClearing, Lyd::of('1.00')),
        ], 'x', CarbonImmutable::now()));
        $withLines = new LedgerAdjustmentChange('x', refundAdjustment()->lines, $this->posted->public_id);

        expect(fn () => ProposeLedgerAdjustment::run($this->officer, new LedgerAdjustmentChange('x', [], $otherBank->public_id), 'x'))->toThrow(AdjustmentEntryNotFound::class)
            ->and(fn () => ProposeLedgerAdjustment::run($this->officer, $withLines, 'x'))->toThrow(AdjustmentEntryNotFound::class);

        ReverseJournalEntry::run($this->posted, 'system');

        expect(fn () => ProposeLedgerAdjustment::run($this->officer, new LedgerAdjustmentChange('x', [], $this->posted->public_id), 'x'))->toThrow(EntryAlreadyReversed::class);
    });
});
