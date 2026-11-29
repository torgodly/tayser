<?php

declare(strict_types=1);

use App\Actions\Customers\RecalculateCustomerAvailable;
use App\Contracts\Activation\BankCustomerDirectory;
use App\Contracts\Customers\CustomerCapacity;
use App\Models\BankCustomerRecord;
use App\Models\Customer;
use App\Models\InstallmentPlan;
use Illuminate\Support\Facades\Notification;
use Tests\Support\Collections;
use Tests\Support\Orders;

beforeEach(function (): void {
    Notification::fake();
    $this->bank = Collections::bank();
    $this->branch = Orders::branch();
    $this->customer = Customer::factory()->active($this->bank, existingDeductionsAmount: 380_000)->withNationalId('205100009999')->create();
    $this->travelTo(Collections::at('2026-10-10 12:00'));
    $this->plan = Collections::plan($this->customer, $this->branch, Orders::phone($this->branch));
    $this->travelTo(Collections::at('2026-10-25 06:10'));
    $this->artisan('deductions:run-days');
    $this->record = fn (string $syncedAt): BankCustomerRecord => BankCustomerRecord::factory()->for($this->bank)->create([
        'national_id_hash' => Customer::hashNationalId('205100009999'),
        'salary_amount' => 2_400_000,
        'existing_deductions_amount' => 755_000, // a 380.00 loan plus Tayser's own 375.00 installment
        'synced_at' => Collections::at($syncedAt),
    ]);
});

it('takes Tayser\'s own installments out of the bank file once the bank has the plan (no double count)', function (): void {
    ($this->record)('2026-11-01 09:00');

    $record = app(BankCustomerDirectory::class)->find($this->bank, '205100009999');
    RecalculateCustomerAvailable::run($this->customer->refresh(), null, 'salary file');

    expect($record?->existing_deductions_amount)->toBe(380_000)
        ->and(BankCustomerRecord::query()->sole()->existing_deductions_amount)->toBe(755_000)
        ->and($this->customer->refresh()->existing_deductions_amount)->toBe(380_000)
        ->and($this->customer->available_amount)->toBe(412_000)
        ->and(app(CustomerCapacity::class)->available($this->customer)->dirham())->toBe(37_000);
});

it('keeps the bank figure when the file was synced before the bank received the plan', function (): void {
    ($this->record)('2026-10-20 09:00');

    expect(app(BankCustomerDirectory::class)->find($this->bank, '205100009999')?->existing_deductions_amount)->toBe(755_000);
});

it('keeps subtracting a plan that ended after the sync, and stops once a later sync no longer lists it', function (): void {
    ($this->record)('2026-11-01 09:00');
    InstallmentPlan::query()->whereKey($this->plan->id)->update(['status' => 'completed', 'completed_at' => Collections::at('2026-11-15 09:00')]);

    expect(app(BankCustomerDirectory::class)->find($this->bank, '205100009999')?->existing_deductions_amount)->toBe(380_000);

    BankCustomerRecord::query()->update(['existing_deductions_amount' => 380_000, 'synced_at' => Collections::at('2026-12-01 09:00')]);

    expect(app(BankCustomerDirectory::class)->find($this->bank, '205100009999')?->existing_deductions_amount)->toBe(380_000);
});

it('never goes below zero and leaves people without a Tayser customer alone', function (): void {
    BankCustomerRecord::factory()->for($this->bank)->create([
        'national_id_hash' => Customer::hashNationalId('205100009999'), 'existing_deductions_amount' => 100_000, 'synced_at' => Collections::at('2026-11-01 09:00'),
    ]);
    BankCustomerRecord::factory()->for($this->bank)->create(['national_id_hash' => Customer::hashNationalId('205100001234'), 'existing_deductions_amount' => 50_000]);

    expect(app(BankCustomerDirectory::class)->find($this->bank, '205100009999')?->existing_deductions_amount)->toBe(0)
        ->and(app(BankCustomerDirectory::class)->find($this->bank, '205100001234')?->existing_deductions_amount)->toBe(50_000)
        ->and(app(BankCustomerDirectory::class)->find($this->bank, '205100000000'))->toBeNull();
});
