<?php

declare(strict_types=1);

use App\Actions\Fulfilment\ConfirmCashHandover;
use App\Actions\Fulfilment\HandOverOrder;
use App\Actions\Fulfilment\SettleDriverCashDifference;
use App\Enums\Fulfilment\CashCollectionStatus;
use App\Enums\Fulfilment\CashSettlementMethod;
use App\Enums\Fulfilment\FulfilmentNotice;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\MerchantRole;
use App\Enums\Ledger\LedgerAccountCode;
use App\Enums\Ledger\LedgerEventType;
use App\Enums\Ledger\SaleType;
use App\Enums\Orders\FulfilmentMethod;
use App\Enums\Orders\PaymentType;
use App\Exceptions\Fulfilment\FulfilmentRefusal;
use App\Models\AuditEntry;
use App\Models\CashCollection;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\ShareAccrual;
use App\Models\TayserOrganization;
use App\Notifications\Fulfilment\FulfilmentNotification;
use App\Support\Money\Lyd;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Notification;
use Tests\Support\Fulfilment;
use Tests\Support\Orders;

beforeEach(function (): void {
    Notification::fake();
    TayserOrganization::factory()->create();
    $this->branch = Orders::branch();
    $this->owner = staffMember(MerchantRole::Owner, $this->branch->merchant);
    $this->manager = staffMember(MerchantRole::BranchManager, branch: $this->branch);
    $this->seller = staffMember(MerchantRole::Seller, branch: $this->branch);
    $this->order = Fulfilment::readyOrder($this->manager, $this->branch, paymentType: PaymentType::Cash);
    $this->driver = Fulfilment::driver($this->branch);
});

/**
 * The lines of the entry posted for an event on a source, as account code => signed amount (debit +).
 *
 * @return array<string, int>
 */
function cashEntryLines(Model $source, LedgerEventType $event): array
{
    $entry = JournalEntry::query()->whereMorphedTo('source', $source)->where('event_type', $event)->sole();

    return JournalLine::query()->whereBelongsTo($entry, 'entry')->with('account')->get()
        ->mapWithKeys(fn (JournalLine $line): array => [$line->account->code->value => $line->debit_amount - $line->credit_amount])->all();
}

function deliverCashByDriver(object $test): CashCollection
{
    Fulfilment::outWithDriver($test->manager, $test->order, $test->driver);
    HandOverOrder::run($test->seller, $test->branch, Fulfilment::code($test->order), $test->order);

    return CashCollection::query()->whereBelongsTo($test->order)->sole();
}

it('puts a delivered cash order\'s cash in the driver\'s custody and posts it (GS6-05)', function (): void {
    $collection = deliverCashByDriver($this);

    expect($collection->status)->toBe(CashCollectionStatus::AwaitingCash)
        ->and($collection->driver_id)->toBe($this->driver->id)
        ->and($collection->expected_amount)->toBe(3_960_000)
        ->and(cashEntryLines($collection, LedgerEventType::CashCollected))->toBe([
            LedgerAccountCode::CashWithDrivers->value => 3_960_000,
            LedgerAccountCode::CustomerReceivables->value => -3_960_000,
        ]);
});

it('accrues Tayser\'s cash share on delivery at the order\'s rate, once', function (): void {
    deliverCashByDriver($this);
    $accrual = ShareAccrual::query()->whereMorphedTo('source', $this->order)->sole();

    expect($accrual->sale_type)->toBe(SaleType::Cash)
        ->and($accrual->base_amount)->toBe(3_960_000)
        ->and($accrual->rate_bps)->toBe(2000)
        ->and($accrual->share_amount)->toBe(360_000);
});

it('does not accrue a share when an installment order is delivered', function (): void {
    $installment = Fulfilment::readyOrder($this->manager, $this->branch, fulfilment: FulfilmentMethod::Pickup);
    HandOverOrder::run($this->seller, $this->branch, Fulfilment::code($installment));

    expect(ShareAccrual::query()->count())->toBe(0);
});

it('confirms the full amount from the driver: received and handed to the branch in the ledger (MW-4.3)', function (): void {
    $collection = ConfirmCashHandover::run($this->seller, deliverCashByDriver($this), Lyd::ofDirham(3_960_000));

    expect($collection->status)->toBe(CashCollectionStatus::Received)
        ->and($collection->shortfall_amount)->toBe(0)
        ->and($collection->surplus_amount)->toBe(0)
        ->and($collection->received_by_id)->toBe($this->seller->id)
        ->and(cashEntryLines($collection, LedgerEventType::CashHandedToBranch))->toBe([
            LedgerAccountCode::MerchantCashOnHand->value => 3_960_000,
            LedgerAccountCode::CashWithDrivers->value => -3_960_000,
        ])
        ->and(AuditEntry::query()->where('event', AuditEvent::CashHandoverConfirmed->value)->count())->toBe(1)
        ->and(fn () => ConfirmCashHandover::run($this->seller, $collection, Lyd::ofDirham(3_960_000)))->toThrow(FulfilmentRefusal::class, 'not_awaiting_cash');
});

it('records a shortage against the driver, posts it to driver cash differences and tells the managers', function (): void {
    $collection = ConfirmCashHandover::run($this->seller, deliverCashByDriver($this), Lyd::ofDirham(3_900_000));

    expect($collection->status)->toBe(CashCollectionStatus::Discrepancy)
        ->and($collection->shortfall_amount)->toBe(60_000)
        ->and($collection->surplus_amount)->toBe(0)
        ->and(cashEntryLines($collection, LedgerEventType::CashHandedToBranch))->toBe([
            LedgerAccountCode::MerchantCashOnHand->value => 3_900_000,
            LedgerAccountCode::DriverCashDifferences->value => 60_000,
            LedgerAccountCode::CashWithDrivers->value => -3_960_000,
        ]);
    Notification::assertSentTo($this->manager, FulfilmentNotification::class, fn (FulfilmentNotification $n): bool => $n->notice === FulfilmentNotice::CashDiscrepancy);
    Notification::assertNotSentTo($this->seller, FulfilmentNotification::class);
});

it('settles a recorded difference once, audited with the manager\'s name (MW-4.4)', function (): void {
    $collection = ConfirmCashHandover::run($this->seller, deliverCashByDriver($this), Lyd::ofDirham(3_900_000));

    $settlement = SettleDriverCashDifference::run($this->manager, $collection, CashSettlementMethod::DeductedByAgreement, 'خُصم من أجر الأسبوع');

    expect($settlement->amount)->toBe(60_000)
        ->and($settlement->driver_id)->toBe($this->driver->id)
        ->and(AuditEntry::query()->where('event', AuditEvent::DriverCashSettled->value)->sole()->causer_id)->toBe($this->manager->id)
        ->and(fn () => SettleDriverCashDifference::run($this->manager, $collection, CashSettlementMethod::HandedOver))->toThrow(FulfilmentRefusal::class, 'already_settled')
        ->and(fn () => SettleDriverCashDifference::run($this->seller, $collection, CashSettlementMethod::HandedOver))->toThrow(AuthorizationException::class);
});

it('posts a shortage handed over later to the till, clearing the driver\'s difference', function (): void {
    $collection = ConfirmCashHandover::run($this->seller, deliverCashByDriver($this), Lyd::ofDirham(3_900_000));

    $settlement = SettleDriverCashDifference::run($this->manager, $collection, CashSettlementMethod::HandedOver);

    expect(cashEntryLines($settlement, LedgerEventType::DriverCashSettled))->toBe([
        LedgerAccountCode::MerchantCashOnHand->value => 60_000,
        LedgerAccountCode::DriverCashDifferences->value => -60_000,
    ])
        ->and(driverBalance($this->driver, LedgerAccountCode::DriverCashDifferences))->toBe(0);
});

it('posts a shortage deducted by agreement as a receivable from the driver', function (): void {
    $collection = ConfirmCashHandover::run($this->seller, deliverCashByDriver($this), Lyd::ofDirham(3_900_000));

    $settlement = SettleDriverCashDifference::run($this->manager, $collection, CashSettlementMethod::DeductedByAgreement);

    expect(cashEntryLines($settlement, LedgerEventType::DriverCashSettled))->toBe([
        LedgerAccountCode::ReceivableFromDrivers->value => 60_000,
        LedgerAccountCode::DriverCashDifferences->value => -60_000,
    ])
        ->and(driverBalance($this->driver, LedgerAccountCode::ReceivableFromDrivers))->toBe(60_000)
        ->and(driverBalance($this->driver, LedgerAccountCode::DriverCashDifferences))->toBe(0);
});

it('mirrors a surplus: handed back to the driver from the till', function (): void {
    $collection = ConfirmCashHandover::run($this->seller, deliverCashByDriver($this), Lyd::ofDirham(4_000_000));

    $settlement = SettleDriverCashDifference::run($this->manager, $collection, CashSettlementMethod::HandedOver);

    expect($settlement->amount)->toBe(40_000)
        ->and(cashEntryLines($settlement, LedgerEventType::DriverCashSettled))->toBe([
            LedgerAccountCode::MerchantCashOnHand->value => -40_000,
            LedgerAccountCode::DriverCashDifferences->value => 40_000,
        ]);
});

it('refuses settling cash without a difference and a negative amount', function (): void {
    $collection = deliverCashByDriver($this);

    expect(fn () => SettleDriverCashDifference::run($this->manager, $collection, CashSettlementMethod::HandedOver))->toThrow(FulfilmentRefusal::class, 'no_discrepancy')
        ->and(fn () => ConfirmCashHandover::run($this->seller, $collection, Lyd::ofDirham(-1)))->toThrow(FulfilmentRefusal::class, 'amount_invalid');
});

it('takes the cash at the branch when the customer collects there', function (): void {
    $pickup = Fulfilment::readyOrder($this->manager, $this->branch, paymentType: PaymentType::Cash, fulfilment: FulfilmentMethod::Pickup);
    HandOverOrder::run($this->seller, $this->branch, Fulfilment::code($pickup));
    $collection = CashCollection::query()->whereBelongsTo($pickup)->sole();

    expect($collection->status)->toBe(CashCollectionStatus::Received)
        ->and($collection->driver_id)->toBeNull()
        ->and($collection->received_amount)->toBe($collection->expected_amount)
        ->and(cashEntryLines($collection, LedgerEventType::CashCollected))->toBe([
            LedgerAccountCode::MerchantCashOnHand->value => 3_960_000,
            LedgerAccountCode::CustomerReceivables->value => -3_960_000,
        ])
        ->and(fn () => ConfirmCashHandover::run($this->seller, $collection, Lyd::ofDirham(3_960_000)))->toThrow(FulfilmentRefusal::class, 'not_awaiting_cash');
});

it('hides another store\'s cash (404)', function (): void {
    $collection = deliverCashByDriver($this);

    expect(fn () => ConfirmCashHandover::run(staffMember(MerchantRole::Owner), $collection, Lyd::ofDirham(1)))
        ->toThrow(fn (AuthorizationException $e) => expect($e->status())->toBe(404));
});

/**
 * A driver's balance (debit − credit) on one merchant account.
 */
function driverBalance(Model $driver, LedgerAccountCode $code): int
{
    return (int) JournalLine::query()->whereMorphedTo('counterparty', $driver)->whereHas('account', fn ($account) => $account->where('code', $code))
        ->selectRaw('coalesce(sum(debit_amount - credit_amount), 0) as balance')->value('balance');
}
