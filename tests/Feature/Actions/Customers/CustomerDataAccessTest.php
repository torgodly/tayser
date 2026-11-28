<?php

declare(strict_types=1);

use App\Actions\Customers\ListCustomers;
use App\Actions\Customers\ShowCustomer;
use App\Actions\Governance\RevealSensitiveField;
use App\Data\Customers\CustomerListCriteria;
use App\Enums\Governance\SensitiveField;
use App\Enums\Identity\BankRole;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\TayserRole;
use App\Models\Bank;
use App\Models\Customer;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    $this->bank = Bank::factory()->create(['name' => 'مصرف الجمهورية']);
    $this->officer = staffMember(BankRole::ActivationOfficer, $this->bank);
    $this->customer = Customer::factory()->active($this->bank)->withNationalId('205100001198')->create(['name' => 'سالم الورفلي']);
});

it('shows the bank its customer with national ID and salary masked by default (B3-01)', function (): void {
    $view = ShowCustomer::run($this->officer, $this->customer)->toArray();

    expect($view['national_id'])->toBe(['display' => '•••••••• 1198', 'revealed' => false, 'revealed_until' => null])
        ->and($view['salary']['display'])->toBe('•••••• د.ل')
        ->and($view['monthly_limit_amount'])->toBe(792_000)
        ->and($view['available_to_buy_amount'])->toBe(792_000)
        ->and($view['bank'])->toBe('مصرف الجمهورية')
        ->and($view)->not->toHaveKey('id');
});

it('reveals for 5 minutes to the own bank and to Tayser, with a reason (B3-02, A2-04)', function (): void {
    RevealSensitiveField::run($this->officer, $this->customer, SensitiveField::Salary, 'مراجعة خصم فاشل للزبون');
    $risk = staffMember(TayserRole::RiskCompliance);
    RevealSensitiveField::run($risk, $this->customer, SensitiveField::NationalId, 'Internal compliance review');

    expect(ShowCustomer::run($this->officer, $this->customer)->toArray()['salary']['display'])->toBe('2,400.00 د.ل')
        ->and(ShowCustomer::run($this->officer, $this->customer)->toArray()['national_id']['revealed'])->toBeFalse()
        ->and(ShowCustomer::run($risk, $this->customer)->toArray()['national_id']['display'])->toBe('205100001198');

    $this->travel(301)->seconds();
    expect(ShowCustomer::run($this->officer, $this->customer)->toArray()['salary']['revealed'])->toBeFalse();
});

it('never reveals to another bank or a merchant, and never shows merchants a profile', function (): void {
    $merchant = staffMember(MerchantRole::Owner);

    expect(fn () => RevealSensitiveField::run(staffMember(BankRole::Manager), $this->customer, SensitiveField::NationalId, 'Other bank wants it'))->toThrow(AuthorizationException::class)
        ->and(fn () => RevealSensitiveField::run($merchant, $this->customer, SensitiveField::Salary, 'Merchant wants it'))->toThrow(AuthorizationException::class)
        ->and(fn () => ShowCustomer::run($merchant, $this->customer))->toThrow(fn (AuthorizationException $denied) => expect($denied->status())->toBe(404))
        ->and($this->customer->allowsSensitiveRevealTo($merchant, SensitiveField::NationalId))->toBeFalse();
});

it('stores the national ID and account number encrypted and keeps them out of serialisation', function (): void {
    $raw = DB::table('customers')->where('id', $this->customer->id)->first();

    expect($raw->national_id)->not->toContain('205100001198')
        ->and((string) $raw->account_number)->not->toContain((string) $this->customer->account_number)
        ->and($this->customer->toArray())->not->toHaveKeys(['national_id', 'national_id_hash', 'account_number', 'bank_salary_amount', 'id']);
});

it('lists only the bank\'s own customers, searchable by name, phone or national ID, in fixed queries', function (): void {
    Customer::factory()->count(3)->active($this->bank)->create();
    Customer::factory()->active()->create();

    ListCustomers::run($this->officer); // warms the permission cache
    DB::enableQueryLog();
    $page = ListCustomers::run($this->officer);
    $page->each(fn (Customer $customer) => $customer->bank->name);
    $queries = count(DB::getQueryLog());
    DB::flushQueryLog();
    Customer::factory()->count(5)->active($this->bank)->create();
    DB::flushQueryLog();
    ListCustomers::run($this->officer)->each(fn (Customer $customer) => $customer->bank->name);

    expect($page->total())->toBe(4)
        ->and(count(DB::getQueryLog()))->toBe($queries)
        ->and(ListCustomers::run($this->officer, new CustomerListCriteria(search: 'الورفلي'))->total())->toBe(1)
        ->and(ListCustomers::run($this->officer, new CustomerListCriteria(search: '205100001198'))->total())->toBe(1)
        ->and(ListCustomers::run($this->officer, new CustomerListCriteria(search: '0'.substr($this->customer->phone->formatE164(), 4)))->total())->toBe(1)
        ->and(ListCustomers::run($this->officer, new CustomerListCriteria(status: 'suspended'))->total())->toBe(0);
});

it('lets Tayser list every bank\'s customers, filtered by bank, and refuses merchants', function (): void {
    Customer::factory()->active()->create();
    $operations = staffMember(TayserRole::Operations);

    expect(ListCustomers::run($operations)->total())->toBe(2)
        ->and(ListCustomers::run($operations, new CustomerListCriteria(bank: $this->bank))->total())->toBe(1)
        ->and(fn () => ListCustomers::run(staffMember(MerchantRole::Owner)))->toThrow(AuthorizationException::class)
        ->and(fn () => new CustomerListCriteria(status: 'nope'))->toThrow(InvalidArgumentException::class);
});
