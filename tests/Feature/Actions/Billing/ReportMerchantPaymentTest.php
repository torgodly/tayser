<?php

declare(strict_types=1);

use App\Actions\Billing\AddPaymentReceipt;
use App\Actions\Billing\MarkMerchantPaymentNotFound;
use App\Actions\Billing\ReportMerchantPayment;
use App\Actions\Billing\VerifyMerchantPayment;
use App\Data\Billing\MerchantPaymentDetails;
use App\Enums\Billing\BillingAlert;
use App\Enums\Billing\BillingRefusalReason;
use App\Enums\Billing\PaymentMethod;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\TayserRole;
use App\Exceptions\Billing\BillingRefused;
use App\Models\Branch;
use App\Models\JournalEntry;
use App\Models\Merchant;
use App\Models\MerchantPayment;
use App\Notifications\Billing\BillingNotification;
use App\States\Billing\NotFound;
use App\States\Billing\PendingVerification;
use App\States\Billing\Verified;
use App\Support\Money\Lyd;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Billing;

beforeEach(function (): void {
    Storage::fake('local');
    $this->billing = Billing::riyada();
    $this->billing->november();
    $this->invoice = $this->billing->issue();
    $this->travelTo(Billing::at('2026-12-03 10:00')); // a Thursday
    $this->report = fn (?UploadedFile $receipt = null, string $amount = '9,600.00'): MerchantPayment => ReportMerchantPayment::run(
        $this->billing->owner,
        new MerchantPaymentDetails($this->billing->merchant, Lyd::of($amount), PaymentMethod::Transfer, Billing::at('2026-12-03'), 'INV-TS-2026-11-0001', $this->invoice, $receipt),
    );
});

it('waits for finance when the owner reports a transfer, answered within one business day (MW-7.2)', function (): void {
    Notification::fake();

    $payment = ($this->report)();

    expect($payment->status)->toBeInstanceOf(PendingVerification::class)
        ->and($payment->submittedBy->is($this->billing->owner))->toBeTrue()
        ->and($payment->verify_by->setTimezone('Africa/Tripoli')->toDateTimeString())->toBe('2026-12-06 10:00:00') // Friday and Saturday skipped
        ->and($payment->isApplied())->toBeFalse()
        ->and($this->invoice->refresh()->paid_amount)->toBe(0);

    Notification::assertSentTo($this->billing->finance, BillingNotification::class, fn (BillingNotification $sent): bool => $sent->alert === BillingAlert::PaymentToVerify);
    Notification::assertNotSentTo($this->billing->owner, BillingNotification::class);
});

it('applies the payment once finance verifies it', function (): void {
    $payment = VerifyMerchantPayment::run($this->billing->finance, ($this->report)());

    expect($payment->status)->toBeInstanceOf(Verified::class)
        ->and($payment->recordedBy->is($this->billing->finance))->toBeTrue()
        ->and($payment->isApplied())->toBeTrue()
        ->and($this->invoice->refresh()->isPaid())->toBeTrue()
        ->and(JournalEntry::query()->whereMorphedTo('source', $payment)->count())->toBe(2);
});

it('asks for the receipt when finance cannot find the transfer, then looks again', function (): void {
    $payment = MarkMerchantPaymentNotFound::run($this->billing->finance, ($this->report)(), 'لم يظهر التحويل في كشف الحساب');

    expect($payment->status)->toBeInstanceOf(NotFound::class)
        ->and(sms()->lastMessageTo($this->billing->owner->phone->formatE164()))->toContain('9,600.00')
        ->and(JournalEntry::query()->whereMorphedTo('source', $payment)->count())->toBe(0);

    $this->travelTo(Billing::at('2026-12-05 11:00')); // Saturday
    $payment = AddPaymentReceipt::run($this->billing->owner, $payment, UploadedFile::fake()->image('receipt.png'));

    expect($payment->status)->toBeInstanceOf(PendingVerification::class)
        ->and($payment->hasReceipt())->toBeTrue()
        ->and($payment->verify_by->setTimezone('Africa/Tripoli')->toDateTimeString())->toBe('2026-12-06 11:00:00');

    expect(VerifyMerchantPayment::run($this->billing->finance, $payment)->isApplied())->toBeTrue();
});

it('lets finance verify a payment it first reported as not found', function (): void {
    $payment = MarkMerchantPaymentNotFound::run($this->billing->finance, ($this->report)(), 'لم يظهر');

    expect(VerifyMerchantPayment::run($this->billing->finance, $payment)->status)->toBeInstanceOf(Verified::class);
});

it('refuses steps the status does not allow', function (): void {
    $payment = VerifyMerchantPayment::run($this->billing->finance, ($this->report)());

    expect(fn () => VerifyMerchantPayment::run($this->billing->finance, $payment))
        ->toThrow(fn (BillingRefused $refused) => expect($refused->reason)->toBe(BillingRefusalReason::PaymentNotPending))
        ->and(fn () => MarkMerchantPaymentNotFound::run($this->billing->finance, $payment, 'سبب'))
        ->toThrow(fn (BillingRefused $refused) => expect($refused->reason)->toBe(BillingRefusalReason::PaymentNotPending))
        ->and(fn () => AddPaymentReceipt::run($this->billing->owner, $payment, UploadedFile::fake()->image('r.jpg')))
        ->toThrow(fn (BillingRefused $refused) => expect($refused->reason)->toBe(BillingRefusalReason::PaymentNotPending));
});

it('needs a note to report a payment not found', function (): void {
    MarkMerchantPaymentNotFound::run($this->billing->finance, ($this->report)(), '  ');
})->throws(BillingRefused::class, 'note_required');

it('needs an open invoice of the store', function (): void {
    ReportMerchantPayment::run($this->billing->owner, $this->billing->payment('100.00', null));
})->throws(BillingRefused::class, 'invoice_not_open');

it('keeps the receipt with the report', function (): void {
    $payment = ($this->report)(UploadedFile::fake()->createWithContent('r.pdf', "%PDF-1.4\n%%EOF\n"));

    expect($payment->hasReceipt())->toBeTrue()
        ->and($payment->getFirstMedia(MerchantPayment::RECEIPT)->disk)->toBe('local');
});

it('lets only the store owner report a payment or add a receipt', function (Closure $actor, int $status): void {
    $payment = MerchantPayment::factory()->notFound()->for($this->billing->merchant)->create();
    $details = new MerchantPaymentDetails($this->billing->merchant, Lyd::of('100.00'), PaymentMethod::Transfer, Billing::at('2026-12-03'), 'TR-1', $this->invoice);

    expect(fn () => ReportMerchantPayment::run($actor->call($this), $details))->toThrow(Billing::denied($status))
        ->and(fn () => AddPaymentReceipt::run($actor->call($this), $payment, UploadedFile::fake()->image('r.jpg')))->toThrow(Billing::denied($status));
})->with([
    'a branch manager' => [fn () => staffMember(MerchantRole::BranchManager, branch: Branch::factory()->for($this->billing->merchant)->create()), 403],
    'a seller' => [fn () => staffMember(MerchantRole::Seller, $this->billing->merchant), 403],
    'Tayser finance' => [fn () => $this->billing->finance, 403],
    'another store\'s owner' => [fn () => staffMember(MerchantRole::Owner, Merchant::factory()->create()), 404],
]);

it('lets only Tayser finance verify', function (Closure $actor, int $status): void {
    $payment = ($this->report)();

    expect(fn () => VerifyMerchantPayment::run($actor->call($this), $payment))->toThrow(Billing::denied($status))
        ->and(fn () => MarkMerchantPaymentNotFound::run($actor->call($this), $payment, 'سبب'))->toThrow(Billing::denied($status));
})->with([
    'the store owner' => [fn () => $this->billing->owner, 403],
    'Tayser support' => [fn () => staffMember(TayserRole::Support, $this->billing->tayser), 403],
    'another store\'s owner' => [fn () => staffMember(MerchantRole::Owner, Merchant::factory()->create()), 404],
]);
