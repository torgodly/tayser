<?php

declare(strict_types=1);

use App\Actions\Billing\MatchUnappliedPayment;
use App\Actions\Billing\RecordMerchantPayment;
use App\Actions\TayserShare\BuildMerchantShareStatement;
use App\Data\Billing\MerchantPaymentDetails;
use App\Enums\Billing\BillingRefusalReason;
use App\Enums\Billing\PaymentMethod;
use App\Enums\Identity\BankRole;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\TayserRole;
use App\Enums\Ledger\LedgerEventType;
use App\Enums\Ledger\SaleType;
use App\Exceptions\Billing\BillingRefused;
use App\Models\AuditEntry;
use App\Models\JournalEntry;
use App\Models\Merchant;
use App\Models\MerchantPayment;
use App\Models\TayserInvoice;
use App\States\Billing\Issued;
use App\States\Billing\Paid;
use App\States\Billing\Verified;
use App\Support\Money\Lyd;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Billing;

beforeEach(function (): void {
    $this->billing = Billing::riyada();
    $this->billing->november();
    $this->invoice = $this->billing->issue();
    $this->travelTo(Billing::at('2026-12-03 10:00'));
});

it('records the November payment: paid 6,000.00, remaining 3,600.00, partly paid (rules.md §5)', function (): void {
    $payment = RecordMerchantPayment::run($this->billing->finance, $this->billing->payment('6,000.00', $this->invoice));
    $invoice = $this->invoice->refresh();
    $statement = BuildMerchantShareStatement::run($this->billing->owner, $this->billing->merchant, Billing::at('2026-11-01'), Billing::at('2026-12-10'));

    expect($payment->status)->toBeInstanceOf(Verified::class)
        ->and($payment->isApplied())->toBeTrue()
        ->and($payment->allocated_amount)->toBe(6_000_000)
        ->and($invoice->paid()->format())->toBe('6,000.00 د.ل')
        ->and($invoice->remaining()->format())->toBe('3,600.00 د.ل')
        ->and($invoice->status)->toBeInstanceOf(Issued::class)
        ->and($invoice->isPartiallyPaid())->toBeTrue()
        ->and($statement->due()->format())->toBe('9,600.00 د.ل')
        ->and($statement->paid->format())->toBe('6,000.00 د.ل')
        ->and($statement->remaining()->format())->toBe('3,600.00 د.ل')
        ->and(JournalEntry::query()->whereMorphedTo('source', $payment)->where('event_type', LedgerEventType::MerchantPaymentRecorded)->count())->toBe(2)
        ->and(sms()->lastMessageTo($this->billing->owner->phone->formatE164()))->toContain('JMH-TR-55812')
        ->and(AuditEntry::query()->where('event', 'billing.payment_recorded')->count())->toBe(1);
});

it('closes the invoice once fully paid', function (): void {
    RecordMerchantPayment::run($this->billing->finance, $this->billing->payment('6,000.00', $this->invoice));
    RecordMerchantPayment::run($this->billing->finance, $this->billing->payment('3,600.00', $this->invoice->refresh(), reference: 'JMH-TR-55813'));

    expect($this->invoice->refresh()->status)->toBeInstanceOf(Paid::class)
        ->and($this->invoice->paid_at)->not->toBeNull();
});

it('settles the oldest invoice first, whatever invoice the payment names', function (): void {
    $this->billing->accrue(SaleType::Installment, '12,000.00', '2026-10-10 10:00');
    $october = TayserInvoice::factory()->forMonth('2026-10')->amount(2_000_000)->for($this->billing->merchant)->create();

    RecordMerchantPayment::run($this->billing->finance, $this->billing->payment('3,000.00', $this->invoice));

    expect($october->refresh()->status)->toBeInstanceOf(Paid::class)
        ->and($this->invoice->refresh()->paid()->format())->toBe('1,000.00 د.ل');
});

it('holds a payment without an invoice number as unapplied until finance matches it (GS8-05)', function (): void {
    $payment = RecordMerchantPayment::run($this->billing->finance, $this->billing->payment('2,000.00', null, reference: 'JMH-TR-55790'));

    expect($payment->isApplied())->toBeFalse()
        ->and($this->invoice->refresh()->paid_amount)->toBe(0)
        ->and(BuildMerchantShareStatement::run($this->billing->finance, $this->billing->merchant, Billing::at('2026-11-01'))->paid->isZero())->toBeTrue()
        ->and(JournalEntry::query()->whereMorphedTo('source', $payment)->count())->toBe(0);

    $matched = MatchUnappliedPayment::run($this->billing->finance, $payment, $this->invoice);

    expect($matched->isApplied())->toBeTrue()
        ->and($matched->invoice->is($this->invoice))->toBeTrue()
        ->and($matched->appliedBy->is($this->billing->finance))->toBeTrue()
        ->and($this->invoice->refresh()->paid()->format())->toBe('2,000.00 د.ل')
        ->and(JournalEntry::query()->whereMorphedTo('source', $payment)->count())->toBe(2)
        ->and(AuditEntry::query()->where('event', 'billing.payment_matched')->count())->toBe(1);
});

it('refuses to match a payment twice or to a paid invoice', function (): void {
    $payment = RecordMerchantPayment::run($this->billing->finance, $this->billing->payment('2,000.00', null));
    MatchUnappliedPayment::run($this->billing->finance, $payment, $this->invoice);

    expect(fn () => MatchUnappliedPayment::run($this->billing->finance, $payment, $this->invoice))
        ->toThrow(fn (BillingRefused $refused) => expect($refused->reason)->toBe(BillingRefusalReason::PaymentAlreadyApplied));

    $paid = TayserInvoice::factory()->forMonth('2026-09')->paid()->for($this->billing->merchant)->create();
    $other = RecordMerchantPayment::run($this->billing->finance, $this->billing->payment('100.00', null));

    expect(fn () => MatchUnappliedPayment::run($this->billing->finance, $other, $paid))
        ->toThrow(fn (BillingRefused $refused) => expect($refused->reason)->toBe(BillingRefusalReason::InvoiceNotOpen));
});

it('refuses to match an invoice of another store', function (): void {
    $payment = RecordMerchantPayment::run($this->billing->finance, $this->billing->payment('2,000.00', null));
    $foreign = TayserInvoice::factory()->forMonth('2026-10')->create();

    MatchUnappliedPayment::run($this->billing->finance, $payment, $foreign);
})->throws(BillingRefused::class, 'invoice_of_another_merchant');

it('keeps an overpayment as credit for the next invoice', function (): void {
    $payment = RecordMerchantPayment::run($this->billing->finance, $this->billing->payment('10,000.00', $this->invoice));

    expect($payment->allocated_amount)->toBe(9_600_000)
        ->and($payment->unallocated()->format())->toBe('400.00 د.ل')
        ->and($this->invoice->refresh()->status)->toBeInstanceOf(Paid::class);
});

it('stores the receipt privately', function (): void {
    Storage::fake('local');
    $details = new MerchantPaymentDetails($this->billing->merchant, Lyd::of('500.00'), PaymentMethod::Cheque, Billing::at('2026-12-02'), 'CHQ-118', $this->invoice, UploadedFile::fake()->image('receipt.jpg'));

    $payment = RecordMerchantPayment::run($this->billing->finance, $details);
    $media = $payment->getFirstMedia(MerchantPayment::RECEIPT);

    expect($payment->hasReceipt())->toBeTrue()
        ->and($media->disk)->toBe('local')
        ->and($media->file_name)->not->toContain('receipt');
});

it('posts cash payments from the merchant\'s till', function (): void {
    $payment = RecordMerchantPayment::run($this->billing->finance, $this->billing->payment('500.00', $this->invoice, PaymentMethod::Cash, reference: null));
    $entry = JournalEntry::query()->whereMorphedTo('source', $payment)->where('book_type', 'merchant')->with('lines.account')->sole();

    expect($entry->lines->pluck('account.code.value')->all())->toContain('1101');
});

it('refuses invalid entries', function (Closure $details, BillingRefusalReason $reason): void {
    expect(fn () => RecordMerchantPayment::run($this->billing->finance, $details->call($this)))
        ->toThrow(fn (BillingRefused $refused) => expect($refused->reason)->toBe($reason));

    expect(MerchantPayment::query()->count())->toBe(0);
})->with([
    'zero amount' => [fn () => $this->billing->payment('0.00', $this->invoice), BillingRefusalReason::InvalidAmount],
    'no reference on a transfer' => [fn () => $this->billing->payment('100.00', $this->invoice, reference: ' '), BillingRefusalReason::ReferenceRequired],
    'a date in the future' => [fn () => $this->billing->payment('100.00', $this->invoice, paidOn: '2026-12-04'), BillingRefusalReason::PaymentDateInFuture],
    'auto-debit by hand' => [fn () => $this->billing->payment('100.00', $this->invoice, PaymentMethod::AutoDebit), BillingRefusalReason::ManualMethodOnly],
    'another store\'s invoice' => [fn () => $this->billing->payment('100.00', TayserInvoice::factory()->forMonth('2026-10')->create()), BillingRefusalReason::InvoiceOfAnotherMerchant],
    'a paid invoice' => [fn () => $this->billing->payment('100.00', TayserInvoice::factory()->forMonth('2026-10')->paid()->for($this->billing->merchant)->create()), BillingRefusalReason::InvoiceNotOpen],
]);

it('refuses an invalid receipt file', function (): void {
    $details = new MerchantPaymentDetails($this->billing->merchant, Lyd::of('500.00'), PaymentMethod::Transfer, Billing::at('2026-12-02'), 'TR-1', $this->invoice, UploadedFile::fake()->create('receipt.exe', 20, 'application/x-msdownload'));

    RecordMerchantPayment::run($this->billing->finance, $details);
})->throws(BillingRefused::class, 'invalid_receipt');

it('lets only Tayser finance record or match payments', function (Closure $actor, int $status): void {
    $payment = MerchantPayment::factory()->unapplied()->for($this->billing->merchant)->create();

    expect(fn () => RecordMerchantPayment::run($actor->call($this), $this->billing->payment('100.00', $this->invoice)))->toThrow(Billing::denied($status))
        ->and(fn () => MatchUnappliedPayment::run($actor->call($this), $payment, $this->invoice))->toThrow(Billing::denied($status));
})->with([
    'the store owner' => [fn () => $this->billing->owner, 403],
    'Tayser operations' => [fn () => staffMember(TayserRole::Operations, $this->billing->tayser), 403],
    'another store\'s owner' => [fn () => staffMember(MerchantRole::Owner, Merchant::factory()->create()), 404],
    'a bank manager' => [fn () => staffMember(BankRole::Manager), 404],
]);
