<?php

declare(strict_types=1);

use App\Actions\Activation\ActivateCustomer;
use App\Actions\Activation\AssignActivationRequest;
use App\Actions\Activation\SubmitActivationRequest;
use App\Actions\Customers\ConfirmSalaryUpdate;
use App\Actions\Customers\RegisterCustomer;
use App\Actions\Customers\RequestSalaryUpdate;
use App\Contracts\Customers\CustomerCapacity;
use App\Data\Customers\CustomerRegistration;
use App\Enums\Customers\SalaryUpdateSource;
use App\Enums\Identity\BankRole;
use App\Models\BankCustomerRecord;
use App\Models\Customer;
use App\Models\TayserOrganization;
use App\States\Activation\Activated;
use App\States\Customers\Active;
use App\Support\Money\Lyd;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Support\ActivationScenario;
use Tests\Support\Collections;
use Tests\Support\Journeys;
use Tests\Support\Orders;

/**
 * GS2 end to end: a customer registers in the app, applies to their bank, the bank's officer claims
 * and activates the request on the bank's file (2,400.00 × 33% − a 380.00 loan = 412.00 a month).
 * Then the capacity stays right through a purchase, the bank receiving the plan and a re-synced
 * bank file that now lists Tayser's own installment among the account's deductions.
 */
beforeEach(function (): void {
    Notification::fake();
    Storage::fake('local');
    TayserOrganization::factory()->create();
    $this->bank = Collections::bank();
    $this->officer = staffMember(BankRole::ActivationOfficer, $this->bank);
    $this->activate = function (): Customer {
        $customer = RegisterCustomer::run(new CustomerRegistration(ActivationScenario::NAME, '+218925551234', '205100009999'));
        BankCustomerRecord::factory()->for($this->bank)->create([
            'national_id_hash' => $customer->national_id_hash, 'name' => ActivationScenario::NAME, 'account_number' => ActivationScenario::ACCOUNT,
            'employer' => ActivationScenario::EMPLOYER, 'salary_amount' => 2_400_000, 'existing_deductions_amount' => 380_000,
            'phone' => '+218925551234', 'synced_at' => now(),
        ]);
        $request = SubmitActivationRequest::run($customer, ActivationScenario::submission($this->bank));

        return ActivateCustomer::run($this->officer, AssignActivationRequest::run($this->officer, $request))->customer->refresh();
    };
});

it('activates a registered customer on the bank\'s file (GS2)', function (): void {
    Journeys::day('2026-10-01 10:00');
    $customer = ($this->activate)();

    expect($customer->status)->toBeInstanceOf(Active::class)
        ->and($customer->activationRequests()->sole()->status)->toBeInstanceOf(Activated::class)
        ->and($customer->bank?->is($this->bank))->toBeTrue()
        ->and($customer->monthlyLimit()->equals(Lyd::of('412')))->toBeTrue()
        ->and(app(CustomerCapacity::class)->available($customer)->dirham())->toBe(412_000)
        ->and(sms()->lastMessageTo('+218925551234'))->toContain('412.00 د.ل')
        ->and(Journeys::booksBalance())->toBeTrue();
});

it('never counts Tayser\'s own installment twice once the bank file lists it among the deductions', function (): void {
    Journeys::day('2026-10-01 10:00');
    $customer = ($this->activate)();
    $branch = Orders::branch();

    Journeys::day('2026-10-10 12:00');
    $plan = Collections::plan($customer, $branch, Orders::headphones($branch)); // 384.00 over 12 × 32.00
    expect(app(CustomerCapacity::class)->available($customer->refresh())->dirham())->toBe(380_000);

    Journeys::day('2026-10-25 06:10', 'deductions:run-days'); // the bank receives the plan
    expect($plan->refresh()->first_sent_to_bank_at)->not->toBeNull();

    Journeys::day('2026-11-01 09:00');
    BankCustomerRecord::query()->update(['salary_amount' => 2_600_000, 'existing_deductions_amount' => 412_000, 'synced_at' => now()]); // loan 380.00 + Tayser 32.00
    ConfirmSalaryUpdate::run($this->officer, RequestSalaryUpdate::run($customer->refresh(), Lyd::of('2600'), SalaryUpdateSource::Bank));

    // 2,600.00 × 33% = 858.00 − the 380.00 loan = 478.00; the plan's 32.00 is committed once: 446.00.
    expect($customer->refresh()->existing_deductions_amount)->toBe(380_000)
        ->and($customer->available_amount)->toBe(478_000)
        ->and(app(CustomerCapacity::class)->available($customer)->dirham())->toBe(446_000)
        ->and(BankCustomerRecord::query()->sole()->existing_deductions_amount)->toBe(412_000) // the bank's raw figure is kept
        ->and(Journeys::booksBalance('merchant', 'bank'))->toBeTrue();
});
