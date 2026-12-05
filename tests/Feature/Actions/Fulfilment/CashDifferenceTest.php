<?php

declare(strict_types=1);

use App\Actions\Fulfilment\ConfirmCashHandover;
use App\Actions\Fulfilment\SettleDriverCashDifference;
use App\Actions\Fulfilment\ShowDriver;
use App\Enums\Fulfilment\CashCollectionStatus;
use App\Enums\Fulfilment\CashSettlementMethod;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\MerchantRole;
use App\Enums\Ledger\LedgerAccountCode;
use App\Enums\Ledger\LedgerEventType;
use App\Exceptions\Fulfilment\FulfilmentRefusal;
use App\Models\AuditEntry;
use App\Models\CashCollection;
use App\Models\Driver;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\Order;
use App\Models\TayserOrganization;
use App\Support\Money\AmountInput;
use App\Support\Money\Lyd;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;
use Tests\Support\Fulfilment;
use Tests\Support\Orders;

/**
 * MW4 QA M2 and M3: a shortfall and a surplus are kept apart and never netted; «خطأ في العدّ · لا فرق» clears a
 * recorded difference with a note.
 */
beforeEach(function (): void {
    Notification::fake();
    TayserOrganization::factory()->create();
    $this->branch = Orders::branch();
    $this->manager = staffMember(MerchantRole::BranchManager, branch: $this->branch);
    $this->seller = staffMember(MerchantRole::Seller, branch: $this->branch);
    $this->driver = Fulfilment::driver($this->branch);
});

function cashWithDriver(Driver $driver, int $expected): CashCollection
{
    $order = Order::factory()->cash()->delivered()->create(['branch_id' => $driver->branch_id, 'total_amount' => $expected]);

    return CashCollection::factory()->create(['order_id' => $order->id, 'driver_id' => $driver->id]);
}

it('records 400.00 received against 330.00 due as a surplus of 70.00, not a debt on the driver', function (): void {
    $collection = ConfirmCashHandover::run($this->seller, cashWithDriver($this->driver, 330_000), Lyd::of('400'));
    $driver = ShowDriver::run($this->manager, $this->driver);

    expect($collection->status)->toBe(CashCollectionStatus::Discrepancy)
        ->and($collection->surplus_amount)->toBe(70_000)
        ->and($collection->shortfall_amount)->toBe(0)
        ->and($driver['cash_surplus'])->toBe(70_000)
        ->and($driver['cash_shortfall'])->toBe(0)
        ->and($driver['cash'][0])->toMatchArray(['cash_surplus' => 70_000, 'cash_shortfall' => 0])
        ->and($driver)->not->toHaveKey('unsettled_difference_amount');
});

it('keeps a shortfall on one order and a surplus on another apart: they never cancel', function (): void {
    ConfirmCashHandover::run($this->seller, cashWithDriver($this->driver, 330_000), Lyd::of('400'));
    $short = ConfirmCashHandover::run($this->seller, cashWithDriver($this->driver, 500_000), Lyd::of('430'));
    $driver = ShowDriver::run($this->manager, $this->driver);

    expect($short->shortfall_amount)->toBe(70_000)
        ->and($driver['cash_shortfall'])->toBe(70_000)
        ->and($driver['cash_surplus'])->toBe(70_000);

    SettleDriverCashDifference::run($this->manager, $short, CashSettlementMethod::HandedOver);
    $after = ShowDriver::run($this->manager, $this->driver);

    expect($after['cash_shortfall'])->toBe(0)
        ->and($after['cash_surplus'])->toBe(70_000);
});

it('clears a counting error with its note: no receivable on the driver, cash on hand corrected, audited', function (): void {
    $collection = ConfirmCashHandover::run($this->seller, cashWithDriver($this->driver, 330_000), Lyd::of('220'));

    $settlement = SettleDriverCashDifference::run($this->manager, $collection, CashSettlementMethod::CountingError, 'أعدنا العدّ: المبلغ كامل');
    $entry = JournalEntry::query()->whereMorphedTo('source', $settlement)->where('event_type', LedgerEventType::DriverCashSettled)->sole();
    $lines = JournalLine::query()->whereBelongsTo($entry, 'entry')->with('account')->get()
        ->mapWithKeys(fn (JournalLine $line): array => [$line->account->code->value => $line->debit_amount - $line->credit_amount])->all();
    $audit = AuditEntry::query()->where('event', AuditEvent::DriverCashSettled->value)->sole();

    expect($settlement->amount)->toBe(110_000)
        ->and($settlement->method)->toBe(CashSettlementMethod::CountingError)
        ->and($lines)->toBe([LedgerAccountCode::MerchantCashOnHand->value => 110_000, LedgerAccountCode::DriverCashDifferences->value => -110_000])
        ->and($audit->causer_id)->toBe($this->manager->id)
        ->and($audit->properties['after']['method'] ?? null)->toBe('counting_error')
        ->and($audit->properties['reason'] ?? null)->toBe('أعدنا العدّ: المبلغ كامل')
        ->and(ShowDriver::run($this->manager, $this->driver)['cash_shortfall'])->toBe(0);
});

it('refuses a counting error without a note, and a seller settling at all', function (): void {
    $collection = ConfirmCashHandover::run($this->seller, cashWithDriver($this->driver, 330_000), Lyd::of('400'));

    expect(fn () => SettleDriverCashDifference::run($this->manager, $collection, CashSettlementMethod::CountingError, '  '))->toThrow(FulfilmentRefusal::class, 'note_required')
        ->and(fn () => SettleDriverCashDifference::run($this->seller, $collection, CashSettlementMethod::CountingError, 'خطأ'))->toThrow(AuthorizationException::class)
        ->and($collection->settlement()->exists())->toBeFalse();
});

it('reads amounts as staff type them: Arabic-Indic digits yes, letters and decimal commas no', function (): void {
    expect(AmountInput::parse('٣٣٠٫٥')?->dirham())->toBe(330_500)
        ->and(AmountInput::parse('3,410.00')?->dirham())->toBe(3_410_000)
        ->and(AmountInput::parse(400)?->dirham())->toBe(400_000)
        ->and(AmountInput::parse('abc'))->toBeNull()
        ->and(AmountInput::parse('33o'))->toBeNull()
        ->and(AmountInput::parse('1,5'))->toBeNull()
        ->and(AmountInput::parse(null))->toBeNull();
});
