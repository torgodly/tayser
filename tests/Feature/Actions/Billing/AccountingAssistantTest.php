<?php

declare(strict_types=1);

use App\Actions\Billing\BuildAccountingAssistant;
use App\Actions\Billing\ExplainShareFigure;
use App\Actions\Billing\RecordMerchantPayment;
use App\Actions\Billing\RunShareDunning;
use App\Actions\Ledger\PostLedgerEvent;
use App\Data\Ledger\Events\MerchantPaymentEvent;
use App\Data\Ledger\Events\MerchantTransferEvent;
use App\Enums\Billing\AssistantAlertType;
use App\Enums\Billing\AssistantFigure;
use App\Enums\Billing\MonthCloseTaskType;
use App\Enums\Identity\MerchantRole;
use App\Enums\Ledger\SaleType;
use App\Models\Bank;
use App\Models\Merchant;
use App\Models\MerchantPayment;
use App\Support\Ledger\LedgerPostings;
use App\Support\Money\Lyd;
use Tests\Support\Billing;
use Tests\Support\FakeLedgerSource;

beforeEach(function (): void {
    $this->billing = Billing::riyada();
    $this->billing->november();
    $this->transfer = fn (string $amount, string $at) => PostLedgerEvent::run(LedgerPostings::transferToMerchant(new MerchantTransferEvent(
        Bank::factory()->create(), $this->billing->merchant, FakeLedgerSource::record(), Lyd::of($amount), Billing::at($at),
    )));
    $this->assistant = fn (mixed $actor = null): mixed => BuildAccountingAssistant::run($actor ?? $this->billing->owner, $this->billing->merchant, Billing::at('2026-11-01'));
    $this->types = fn ($report): array => array_map(fn ($alert) => $alert->type, $report->alerts);
});

it('finds the books in agreement and walks the month-close checklist (R8.5)', function (): void {
    ($this->transfer)('46,800.00', '2026-11-28 12:00');
    $invoice = $this->billing->issue();
    $this->travelTo(Billing::at('2026-12-03 10:00'));
    RecordMerchantPayment::run($this->billing->finance, $this->billing->payment('9,600.00', $invoice));

    $report = ($this->assistant)();

    expect($report->alerts)->toBe([])
        ->and($report->isDone(MonthCloseTaskType::InvoiceIssued))->toBeTrue()
        ->and($report->isDone(MonthCloseTaskType::InvoiceSettled))->toBeTrue()
        ->and($report->isDone(MonthCloseTaskType::BooksReconciled))->toBeTrue()
        ->and($report->canClose())->toBeTrue();
});

it('flags transfers that do not match the collected installments, for the store only', function (): void {
    ($this->transfer)('40,000.00', '2026-11-28 12:00');
    $this->travelTo(Billing::at('2026-11-29 10:00'));

    $alert = ($this->assistant)()->alerts[0];

    expect($alert->type)->toBe(AssistantAlertType::TransfersMismatch)
        ->and($alert->expected->format())->toBe('46,800.00 د.ل')
        ->and($alert->actual->format())->toBe('40,000.00 د.ل')
        ->and($alert->difference()->format())->toBe('-6,800.00 د.ل')
        ->and($alert->message('ar'))->toContain('40,000.00')
        ->and(($this->types)(($this->assistant)($this->billing->finance)))->toBe([]);
});

it('flags a payment in the ledger that no invoice knows of', function (): void {
    ($this->transfer)('46,800.00', '2026-11-28 12:00');
    $this->billing->issue();
    PostLedgerEvent::run(LedgerPostings::merchantPaymentRecorded(new MerchantPaymentEvent(
        $this->billing->merchant, $this->billing->tayser, FakeLedgerSource::record(), Lyd::of('500.00'), Billing::at('2026-12-01 09:00'),
    )));

    $report = ($this->assistant)($this->billing->finance);

    expect(($this->types)($report))->toBe([AssistantAlertType::ReceivableMismatch])
        ->and($report->alerts[0]->expected->format())->toBe('9,600.00 د.ل')
        ->and($report->alerts[0]->actual->format())->toBe('9,100.00 د.ل')
        ->and($report->isDone(MonthCloseTaskType::BooksReconciled))->toBeFalse();
});

it('raises late alerts: overdue invoices for both, waiting payments for Tayser', function (): void {
    ($this->transfer)('46,800.00', '2026-11-28 12:00');
    $this->billing->issue();
    $this->travelTo(Billing::at('2026-12-12 10:00'));
    RunShareDunning::run();
    MerchantPayment::factory()->overdueForVerification()->for($this->billing->merchant)->create();
    MerchantPayment::factory()->unapplied()->for($this->billing->merchant)->create();

    $owner = ($this->assistant)();
    $finance = ($this->assistant)($this->billing->finance);

    expect(($this->types)($owner))->toBe([AssistantAlertType::InvoiceOverdue])
        ->and($owner->alerts[0]->days)->toBe(5)
        ->and($owner->alerts[0]->reference)->toBe('INV-TS-2026-11-0001')
        ->and(($this->types)($finance))->toBe([AssistantAlertType::InvoiceOverdue, AssistantAlertType::PaymentVerificationLate, AssistantAlertType::PaymentUnapplied])
        ->and($finance->isDone(MonthCloseTaskType::PaymentsVerified))->toBeFalse()
        ->and($finance->isDone(MonthCloseTaskType::PaymentsMatched))->toBeFalse()
        ->and($finance->isDone(MonthCloseTaskType::InvoiceSettled))->toBeFalse();
});

it('keeps the invoice task open while the month runs', function (): void {
    $this->travelTo(Billing::at('2026-11-29 10:00'));

    expect(($this->assistant)()->isDone(MonthCloseTaskType::InvoiceIssued))->toBeFalse();
});

it('explains a figure with the journal lines behind it, in the viewer\'s own book', function (): void {
    $invoice = $this->billing->issue();
    $this->travelTo(Billing::at('2026-12-03 10:00'));
    RecordMerchantPayment::run($this->billing->finance, $this->billing->payment('6,000.00', $invoice));
    $this->travelTo(Billing::at('2026-12-04 10:00'));
    $explain = fn (AssistantFigure $figure, mixed $actor = null) => ExplainShareFigure::run($actor ?? $this->billing->owner, $this->billing->merchant, $figure, Billing::at('2026-11-01'));

    $due = $explain(AssistantFigure::Due);
    $invoiced = $explain(AssistantFigure::Invoiced, $this->billing->finance);
    $outstanding = $explain(AssistantFigure::Outstanding);

    expect($due->credit->format())->toBe('9,600.00 د.ل')
        ->and($due->lines->total())->toBe(8)
        ->and($due->figure->book->is($this->billing->merchant))->toBeTrue()
        ->and($explain(AssistantFigure::Paid)->debit->format())->toBe('6,000.00 د.ل')
        ->and($invoiced->debit->format())->toBe('9,600.00 د.ل')
        ->and($invoiced->figure->book->is($this->billing->tayser))->toBeTrue()
        ->and($invoiced->lines->getCollection()->first()->entry->source->is($invoice))->toBeTrue()
        ->and($outstanding->credit->minus($outstanding->debit)->format())->toBe('3,600.00 د.ل');
});

it('is for the store\'s finance staff and Tayser finance only', function (Closure $actor, int $status): void {
    expect(fn () => ($this->assistant)($actor->call($this)))->toThrow(Billing::denied($status))
        ->and(fn () => ExplainShareFigure::run($actor->call($this), $this->billing->merchant, AssistantFigure::Due, Billing::at('2026-11-01')))->toThrow(Billing::denied($status));
})->with([
    'a seller' => [fn () => staffMember(MerchantRole::Seller, $this->billing->merchant), 403],
    'another store\'s owner' => [fn () => staffMember(MerchantRole::Owner, Merchant::factory()->create()), 404],
]);

it('only counts installment shares against transfers', function (): void {
    ($this->transfer)('46,800.00', '2026-11-28 12:00');
    $this->billing->accrue(SaleType::Cash, '1,100.00', '2026-11-20 12:00');
    $this->travelTo(Billing::at('2026-11-29 10:00'));

    expect(($this->assistant)()->alerts)->toBe([]);
});
