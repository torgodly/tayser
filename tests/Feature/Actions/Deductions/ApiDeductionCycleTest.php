<?php

declare(strict_types=1);

use App\Contracts\Customers\CustomerCapacity;
use App\Enums\Deductions\CollectionAlert;
use App\Enums\Deductions\DeductionFailureReason;
use App\Enums\Deductions\DeductionMethod;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\TayserRole;
use App\Enums\Ledger\LedgerEventType;
use App\Models\Bank;
use App\Models\DeductionBatch;
use App\Models\JournalEntry;
use App\Models\TayserOrganization;
use App\Notifications\Deductions\CollectionNotification;
use App\States\Deductions\Approved;
use App\States\Deductions\Exported;
use App\States\Plans\InstallmentStatus\Deducted;
use App\States\Plans\InstallmentStatus\MovedToEnd;
use App\States\Plans\InstallmentStatus\PendingBankConfirmation;
use App\States\Plans\InstallmentStatus\Retrying;
use App\States\Plans\InstallmentStatus\Scheduled;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Collections;
use Tests\Support\Orders;

beforeEach(function (): void {
    Notification::fake();
    Storage::fake('local');
    $this->bank = Collections::bank();
    $this->branch = Orders::branch();
    $this->customer = Collections::customer($this->bank);
    $this->owner = staffMember(MerchantRole::Owner, $this->branch->merchant);
    $this->travelTo(Collections::at('2026-10-10 12:00'));
    $this->plan = Collections::plan($this->customer, $this->branch, Orders::phone($this->branch));
    $this->first = Collections::installment($this->plan, 1);
});

it('does nothing before the deduction day, then deducts and settles an API batch on the 25th (R3.2)', function (): void {
    $this->travelTo(Collections::at('2026-10-24 23:00'));
    $this->artisan('deductions:run-days')->assertSuccessful();
    expect(DeductionBatch::query()->count())->toBe(0);

    $this->travelTo(Collections::at('2026-10-25 06:10'));
    $this->artisan('deductions:run-days')->assertSuccessful();
    $this->artisan('deductions:run-days')->assertSuccessful();

    $batch = Collections::batch($this->bank);
    $first = $this->first->refresh();

    expect(DeductionBatch::query()->count())->toBe(1)
        ->and($batch->status)->toBeInstanceOf(Approved::class)
        ->and($batch->method)->toBe(DeductionMethod::Api)
        ->and($batch->succeeded_count)->toBe(1)
        ->and($first->status)->toBeInstanceOf(Deducted::class)
        ->and($first->deduction_method)->toBe(DeductionMethod::Api)
        ->and($first->attempts)->toBe(1)
        ->and(Collections::installment($this->plan, 2)->status)->toBeInstanceOf(Scheduled::class)
        ->and($this->plan->refresh()->first_sent_to_bank_at)->not->toBeNull()
        ->and(JournalEntry::query()->whereMorphedTo('source', $first)->where('event_type', LedgerEventType::InstallmentDeducted)->count())->toBe(2)
        ->and(app(CustomerCapacity::class)->available($this->customer)->dirham())->toBe(417_000);
});

it('retries a failure on the 28th and tells the customer and the store (R4.1, R4.5, GS7-02)', function (): void {
    Collections::api()->failNext($this->first->reference, DeductionFailureReason::InsufficientBalance);
    $this->travelTo(Collections::at('2026-10-25 06:10'));
    $this->artisan('deductions:run-days');

    expect($this->first->refresh()->status)->toBeInstanceOf(Retrying::class)
        ->and(sms()->lastMessageTo($this->customer->phone->formatE164()))->toContain('2026-10-28')
        ->and(JournalEntry::query()->where('event_type', LedgerEventType::DeductionFailed)->count())->toBe(0);
    Notification::assertSentTo($this->owner, CollectionNotification::class, fn (CollectionNotification $n): bool => $n->alert === CollectionAlert::DeductionsFailed);

    $this->travelTo(Collections::at('2026-10-28 06:10'));
    $this->artisan('deductions:run-days');

    expect($this->first->refresh()->status)->toBeInstanceOf(Deducted::class)
        ->and($this->first->attempts)->toBe(2)
        ->and(Collections::batch($this->bank, DeductionBatch::RETRY_ATTEMPT)->status)->toBeInstanceOf(Approved::class);
});

it('moves an installment that fails twice to the end of the plan, with no fees (R4.3, GS7-03)', function (): void {
    Collections::api()->failNext($this->first->reference);
    $this->travelTo(Collections::at('2026-10-25 06:10'));
    $this->artisan('deductions:run-days');
    Collections::api()->failNext($this->first->reference);
    $this->travelTo(Collections::at('2026-10-28 06:10'));
    $this->artisan('deductions:run-days');

    $moved = $this->first->refresh();
    $replacement = $moved->movedTo()->firstOrFail();

    expect($moved->status)->toBeInstanceOf(MovedToEnd::class)
        ->and($moved->failed_at)->not->toBeNull()
        ->and($replacement->sequence)->toBe(13)
        ->and($replacement->amount)->toBe(375_000)
        ->and($replacement->due_month->format('Y-m'))->toBe('2027-10')
        ->and($replacement->original_due_month->format('Y-m'))->toBe('2026-10')
        ->and($replacement->recoversArrears())->toBeTrue()
        ->and($this->plan->refresh()->ends_on->toDateString())->toBe('2027-10-25')
        ->and((int) $this->plan->installments()->sum('amount'))->toBe(4_875_000) // PostgreSQL sums numeric as a string
        ->and(sms()->lastMessageTo($this->customer->phone->formatE164()))->toContain('2027-10-25')
        ->and(JournalEntry::query()->whereMorphedTo('source', $moved)->where('event_type', LedgerEventType::DeductionFailed)->count())->toBe(2);
});

it('falls back to an Excel file and suggests manual mode to Tayser when the API is down (GS7-05)', function (): void {
    $operations = staffMember(TayserRole::Operations, TayserOrganization::current());
    Collections::api()->goDown();
    $this->travelTo(Collections::at('2026-10-25 06:10'));
    $this->artisan('deductions:run-days');

    $batch = Collections::batch($this->bank);

    expect($batch->status)->toBeInstanceOf(Exported::class)
        ->and($batch->method)->toBe(DeductionMethod::File)
        ->and($batch->integration_down_at)->not->toBeNull()
        ->and($batch->export_path)->not->toBeNull()
        ->and(Storage::disk('local')->exists((string) $batch->export_path))->toBeTrue()
        ->and($this->first->refresh()->status)->toBeInstanceOf(PendingBankConfirmation::class);
    Notification::assertSentTo($operations, CollectionNotification::class, fn (CollectionNotification $n): bool => $n->alert === CollectionAlert::IntegrationDown);
});

it('skips banks that are suspended', function (): void {
    Bank::query()->whereKey($this->bank->id)->update(['status' => 'suspended']);
    $this->travelTo(Collections::at('2026-10-25 06:10'));
    $this->artisan('deductions:run-days');

    expect(DeductionBatch::query()->count())->toBe(0);
});
