<?php

declare(strict_types=1);

use App\Actions\Activation\SubmitActivationRequest;
use App\Actions\Customers\RegisterCustomer;
use App\Data\Activation\ActivationSubmission;
use App\Data\Customers\CustomerRegistration;
use App\Enums\Activation\ActivationRefusalReason;
use App\Enums\Activation\FieldMatch;
use App\Enums\Activation\MatchOutcome;
use App\Enums\Customers\BankAccountType;
use App\Enums\Customers\CustomerRefusalReason;
use App\Enums\Governance\AuditEvent;
use App\Exceptions\Activation\ActivationRefused;
use App\Exceptions\Customers\CustomerActionRefused;
use App\Models\AuditEntry;
use App\Models\Bank;
use App\Models\Customer;
use App\States\Activation\Submitted;
use App\States\Customers\PendingActivation;
use App\States\Customers\Registered;
use App\Support\Money\Lyd;
use Illuminate\Support\Facades\DB;
use Tests\Support\ActivationScenario;

beforeEach(function (): void {
    $this->bank = Bank::factory()->create(['code' => 'JMH', 'name' => 'مصرف الجمهورية']);
});

function refusalCode(Closure $step): string
{
    try {
        $step();
    } catch (ActivationRefused|CustomerActionRefused $refusal) {
        return $refusal->code();
    }

    throw new RuntimeException('The step was not refused.');
}

it('registers a customer with an encrypted national ID they can be found by', function (): void {
    $customer = RegisterCustomer::run(new CustomerRegistration('  سالم الورفلي ', '0925551198', '205100001198'));

    $raw = DB::table('customers')->where('id', $customer->id)->first();
    expect($customer->status)->toBeInstanceOf(Registered::class)
        ->and($customer->phone->formatE164())->toBe('+218925551198')
        ->and($customer->name)->toBe('سالم الورفلي')
        ->and($raw->national_id)->not->toContain('205100001198')
        ->and($customer->refresh()->national_id)->toBe('205100001198')
        ->and(Customer::query()->where('national_id_hash', Customer::hashNationalId('205100001198'))->sole()->is($customer))->toBeTrue()
        ->and(refusalCode(fn () => RegisterCustomer::run(new CustomerRegistration('آخر', '+218925551198', '205100009999'))))->toBe(CustomerRefusalReason::AlreadyRegistered->value)
        ->and(refusalCode(fn () => RegisterCustomer::run(new CustomerRegistration('آخر', '0925550000', '205100001198'))))->toBe(CustomerRefusalReason::AlreadyRegistered->value);
});

it('refuses malformed registrations and submissions', function (Closure $build): void {
    expect($build)->toThrow(InvalidArgumentException::class);
})->with([
    'short national ID' => [fn () => new CustomerRegistration('سالم', '0925551198', '12345')],
    'landline phone' => [fn () => new CustomerRegistration('سالم', '0213334444', '205100001198')],
    'empty name' => [fn () => new CustomerRegistration(' ', '0925551198', '205100001198')],
    'zero salary' => [fn () => new ActivationSubmission('JMH', 'سالم', '001200045521', BankAccountType::Individual, 'وزارة', null, Lyd::zero())],
    'letters in account' => [fn () => new ActivationSubmission('JMH', 'سالم', '00AB45521', BankAccountType::Individual, 'وزارة', null, Lyd::of('2400'))],
    'no employer' => [fn () => new ActivationSubmission('JMH', 'سالم', '001200045521', BankAccountType::Individual, '', null, Lyd::of('2400'))],
]);

it('matches a submission field by field against the bank file and starts the 24-hour clock', function (): void {
    $this->freezeSecond();
    $customer = ActivationScenario::customer($this->bank);

    $request = SubmitActivationRequest::run($customer, ActivationScenario::submission($this->bank));

    $raw = DB::table('activation_requests')->where('id', $request->id)->first();
    expect($request->status)->toBeInstanceOf(Submitted::class)
        ->and($request->reference)->toBe(sprintf('KYC-%05d', $request->id))
        ->and($request->match_outcome)->toBe(MatchOutcome::Matched)
        ->and(array_unique(array_values($request->field_matches)))->toBe([FieldMatch::Match->value])
        ->and($request->due_at->equalTo(now()->addHours(24)))->toBeTrue()
        ->and($request->bankSalary()?->equals(Lyd::of('2400')))->toBeTrue()
        ->and($request->submitted_data['national_id'])->toBe($customer->national_id)
        ->and($raw->submitted_data)->not->toContain($customer->national_id)
        ->and($raw->bank_record)->not->toContain(ActivationScenario::ACCOUNT)
        ->and($customer->refresh()->status)->toBeInstanceOf(PendingActivation::class)
        ->and($customer->bank_id)->toBe($this->bank->id)
        ->and($customer->declared_salary_amount)->toBe(2_400_000)
        ->and(AuditEntry::query()->where('event', AuditEvent::ActivationSubmitted->value)->sole()->organization_id)->toBe($this->bank->id);
});

it('names the most blocking match outcome', function (array $record, string $salary, string $name, BankAccountType $type, MatchOutcome $outcome, ?string $mismatch): void {
    $customer = ActivationScenario::customer($this->bank, $record);

    $request = SubmitActivationRequest::run($customer, ActivationScenario::submission($this->bank, $salary, $name, $type));

    expect($request->match_outcome)->toBe($outcome);

    if ($mismatch !== null) {
        expect($request->field_matches[$mismatch])->toBe(FieldMatch::Mismatch->value);
    }
})->with([
    'salary differs' => [[], '2600', ActivationScenario::NAME, BankAccountType::Individual, MatchOutcome::SalaryMismatch, 'salary'],
    'name differs' => [['name' => 'سالم الورفلّي بن علي'], '2400', ActivationScenario::NAME, BankAccountType::Individual, MatchOutcome::NameMismatch, 'name'],
    'account differs' => [['account_number' => '009999999999'], '2400', ActivationScenario::NAME, BankAccountType::Individual, MatchOutcome::DataMismatch, 'account_number'],
    'joint account' => [['account_type' => BankAccountType::Joint], '2400', ActivationScenario::NAME, BankAccountType::Joint, MatchOutcome::JointAccount, null],
    'name before salary' => [['name' => 'أحمد علي'], '2600', ActivationScenario::NAME, BankAccountType::Individual, MatchOutcome::NameMismatch, 'salary'],
    'arabic spelling variants' => [['name' => 'أسامة الزوى'], '2400', 'اسامه الزوي', BankAccountType::Individual, MatchOutcome::Matched, null],
]);

it('marks a person missing from the bank file as not a bank customer', function (): void {
    $customer = ActivationScenario::customer($this->bank, onFile: false);

    $request = SubmitActivationRequest::run($customer, ActivationScenario::submission($this->bank));

    expect($request->match_outcome)->toBe(MatchOutcome::NotBankCustomer)
        ->and($request->bank_record)->toBeNull()
        ->and(array_unique(array_values($request->field_matches)))->toBe([FieldMatch::Missing->value]);
});

it('refuses a bank that is not a partner, with a reason code (GS2-06)', function (): void {
    $customer = ActivationScenario::customer($this->bank);
    $suspended = Bank::factory()->suspended()->create(['code' => 'OLD']);

    expect(refusalCode(fn () => SubmitActivationRequest::run($customer, ActivationScenario::submission(Bank::factory()->make(['code' => 'NOPE'])))))
        ->toBe(ActivationRefusalReason::BankNotPartner->value)
        ->and(refusalCode(fn () => SubmitActivationRequest::run($customer, ActivationScenario::submission($suspended))))
        ->toBe(ActivationRefusalReason::BankNotPartner->value)
        ->and($customer->refresh()->status)->toBeInstanceOf(Registered::class);
});

it('keeps one open request per customer and refuses customers already decided', function (): void {
    $customer = ActivationScenario::customer($this->bank);
    SubmitActivationRequest::run($customer, ActivationScenario::submission($this->bank));
    $active = Customer::factory()->active($this->bank)->create();

    expect(refusalCode(fn () => SubmitActivationRequest::run($customer->refresh(), ActivationScenario::submission($this->bank))))
        ->toBe(ActivationRefusalReason::RequestAlreadyOpen->value)
        ->and(refusalCode(fn () => SubmitActivationRequest::run($active, ActivationScenario::submission($this->bank))))
        ->toBe(ActivationRefusalReason::NotEligible->value);
});

it('lets a rejected customer apply again', function (): void {
    $customer = Customer::factory()->rejected($this->bank)->create(['name' => ActivationScenario::NAME]);

    $request = SubmitActivationRequest::run($customer, ActivationScenario::submission($this->bank));

    expect($request->status)->toBeInstanceOf(Submitted::class)
        ->and($customer->refresh()->status)->toBeInstanceOf(PendingActivation::class);
});
