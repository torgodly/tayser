<?php

declare(strict_types=1);

use App\Actions\Activation\AcceptBankSalary;
use App\Actions\Activation\ActivateCustomer;
use App\Actions\Activation\AssignActivationRequest;
use App\Actions\Activation\CorrectDeclaredSalary;
use App\Actions\Activation\SubmitActivationRequest;
use App\Enums\Activation\ActivationAlert;
use App\Enums\Activation\ActivationRefusalReason;
use App\Enums\Activation\MatchOutcome;
use App\Enums\Customers\BankAccountType;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\BankRole;
use App\Enums\Identity\TayserRole;
use App\Enums\Organizations\BankLimitPolicy;
use App\Exceptions\Activation\ActivationRefused;
use App\Models\AuditEntry;
use App\Models\Bank;
use App\Models\Customer;
use App\Notifications\Activation\ActivationRequestNotification;
use App\States\Activation\Activated;
use App\States\Activation\AwaitingCustomer;
use App\States\Activation\UnderReview;
use App\States\Customers\Active;
use App\States\Customers\PendingActivation;
use App\Support\Money\Lyd;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;
use Tests\Support\ActivationScenario;

beforeEach(function (): void {
    $this->bank = Bank::factory()->create(['code' => 'JMH']);
    $this->officer = ActivationScenario::officer($this->bank);
});

it('activates a matched customer on the bank salary, 2,400.00 × 33% = 792.00 (B2-02)', function (): void {
    $request = ActivationScenario::inReview($this->officer);

    $activated = ActivateCustomer::run($this->officer, $request);

    $customer = $activated->customer->refresh();
    expect($activated->status)->toBeInstanceOf(Activated::class)
        ->and($activated->decided_by_id)->toBe($this->officer->id)
        ->and($customer->status)->toBeInstanceOf(Active::class)
        ->and($customer->monthlyLimit()->equals(Lyd::of('792')))->toBeTrue()
        ->and($customer->bank_salary_amount)->toBe(2_400_000)
        ->and($customer->activated_by_id)->toBe($this->officer->id)
        ->and(sms()->lastMessageTo($customer->phone->formatE164()))->toContain('792.00 د.ل')
        ->and(AuditEntry::query()->where('event', AuditEvent::ActivationActivated->value)->sole()->causer_id)->toBe($this->officer->id);
});

it('subtracts deductions already on the account: 2,400.00 × 33% − 380.00 = 412.00 (ADR 0002)', function (): void {
    $request = ActivationScenario::inReview($this->officer, ['existing_deductions_amount' => 380_000]);

    $customer = ActivateCustomer::run($this->officer, $request)->customer->refresh();

    expect($customer->monthlyLimit()->equals(Lyd::of('412')))->toBeTrue()
        ->and($customer->existing_deductions_amount)->toBe(380_000);
});

it('applies the bank policy: no limit means the whole salary minus deductions', function (): void {
    $this->bank->forceFill(['limit_policy' => BankLimitPolicy::None])->save();
    $request = ActivationScenario::inReview($this->officer, ['existing_deductions_amount' => 200_000]);

    expect(ActivateCustomer::run($this->officer, $request)->customer->refresh()->monthlyLimit()->equals(Lyd::of('2200')))->toBeTrue();
});

it('approves on the bank salary when the declared one differs, and waits for the customer (GS2-04)', function (): void {
    $this->freezeSecond();
    $request = ActivationScenario::inReview($this->officer, ['salary_amount' => 2_400_000], salary: '2600');

    $pending = ActivateCustomer::run($this->officer, $request);

    expect($pending->match_outcome)->toBe(MatchOutcome::SalaryMismatch)
        ->and($pending->status)->toBeInstanceOf(AwaitingCustomer::class)
        ->and($pending->deadline_paused_at)->not->toBeNull()
        ->and($pending->available_amount)->toBe(792_000)
        ->and($pending->customer->refresh()->status)->toBeInstanceOf(PendingActivation::class)
        ->and(sms()->lastMessageTo($pending->customer->phone->formatE164()))->toContain('792.00');

    Notification::fake();
    $accepted = AcceptBankSalary::run($pending->customer, $pending);

    expect($accepted->status)->toBeInstanceOf(Activated::class)
        ->and($accepted->customer->refresh()->bank_salary_amount)->toBe(2_400_000)
        ->and($accepted->customer->declared_salary_amount)->toBe(2_600_000)
        ->and($accepted->customer->activated_by_id)->toBe($this->officer->id);
    Notification::assertSentTo($this->officer, ActivationRequestNotification::class, fn ($n) => $n->alert === ActivationAlert::CustomerResponded);
});

it('lets the customer correct the declared salary instead: re-matched, back to the officer, clock resumed', function (): void {
    $this->freezeSecond();
    $request = ActivationScenario::inReview($this->officer, salary: '2600');
    $due = $request->due_at;
    $pending = ActivateCustomer::run($this->officer, $request);
    $this->travel(2)->hours();

    $corrected = CorrectDeclaredSalary::run($pending->customer, $pending, Lyd::of('2400'));

    expect($corrected->status)->toBeInstanceOf(UnderReview::class)
        ->and($corrected->match_outcome)->toBe(MatchOutcome::Matched)
        ->and($corrected->available_amount)->toBeNull()
        ->and($corrected->due_at->equalTo($due->addHours(2)))->toBeTrue()
        ->and($corrected->isAssignedTo($this->officer))->toBeTrue()
        ->and(ActivateCustomer::run($this->officer, $corrected)->status)->toBeInstanceOf(Activated::class);
});

it('keeps customer steps to the customer and the right step', function (): void {
    $pending = ActivateCustomer::run($this->officer, ActivationScenario::inReview($this->officer, salary: '2600'));
    $stranger = Customer::factory()->create();
    $matched = ActivationScenario::inReview(ActivationScenario::officer());

    expect(fn () => AcceptBankSalary::run($stranger, $pending))->toThrow(AuthorizationException::class)
        ->and(fn () => CorrectDeclaredSalary::run($stranger, $pending, Lyd::of('2400')))->toThrow(AuthorizationException::class)
        ->and(fn () => CorrectDeclaredSalary::run($pending->customer, $pending, Lyd::zero()))->toThrow(InvalidArgumentException::class)
        ->and(fn () => AcceptBankSalary::run($matched->customer, $matched))->toThrow(ActivationRefused::class);
});

it('locks activation for a non-customer, a name or account mismatch, and a joint account without own salary', function (array $record, bool $onFile, ActivationRefusalReason $reason): void {
    $customer = ActivationScenario::customer($this->bank, $record, $onFile);
    $type = ($record['account_type'] ?? null) === BankAccountType::Joint ? BankAccountType::Joint : BankAccountType::Individual;
    $request = AssignActivationRequest::run($this->officer, SubmitActivationRequest::run($customer, ActivationScenario::submission($this->bank, type: $type)));

    expect(fn () => ActivateCustomer::run($this->officer, $request))
        ->toThrow(fn (ActivationRefused $refused) => expect($refused->reason)->toBe($reason))
        ->and($request->refresh()->status)->toBeInstanceOf(UnderReview::class);
})->with([
    'not a bank customer' => [[], false, ActivationRefusalReason::NotBankCustomer],
    'name mismatch' => [['name' => 'خالد المصراتي'], true, ActivationRefusalReason::NameMismatch],
    'account mismatch' => [['account_number' => '009999999999'], true, ActivationRefusalReason::DataMismatch],
    'joint, salary not in own name' => [['account_type' => BankAccountType::Joint, 'salary_in_own_name' => false], true, ActivationRefusalReason::JointAccountNotOwnSalary],
]);

it('allows a joint account when the salary is paid in the customer\'s own name (B2-06)', function (): void {
    $customer = ActivationScenario::customer($this->bank, ['account_type' => BankAccountType::Joint, 'salary_in_own_name' => true]);
    $request = AssignActivationRequest::run($this->officer, SubmitActivationRequest::run($customer, ActivationScenario::submission($this->bank, type: BankAccountType::Joint)));

    expect(ActivateCustomer::run($this->officer, $request)->status)->toBeInstanceOf(Activated::class);
});

it('lets only the assigned officer decide, never Tayser', function (): void {
    $request = ActivationScenario::inReview($this->officer);
    $colleague = staffMember(BankRole::ActivationOfficer, $this->bank);

    expect(fn () => ActivateCustomer::run($colleague, $request))->toThrow(AuthorizationException::class)
        ->and(fn () => ActivateCustomer::run(staffMember(TayserRole::GeneralManager), $request))->toThrow(AuthorizationException::class)
        ->and(fn () => ActivateCustomer::run(ActivationScenario::officer(), $request))
        ->toThrow(fn (AuthorizationException $denied) => expect($denied->status())->toBe(404));
});

it('refuses illegal transitions: an unclaimed or already decided request', function (): void {
    $unclaimed = ActivationScenario::submitted($this->bank);
    $request = ActivationScenario::inReview($this->officer);
    ActivateCustomer::run($this->officer, $request);

    expect(fn () => ActivateCustomer::run($this->officer, $unclaimed))->toThrow(AuthorizationException::class)
        ->and(fn () => ActivateCustomer::run($this->officer, $request->refresh()))
        ->toThrow(fn (ActivationRefused $refused) => expect($refused->reason)->toBe(ActivationRefusalReason::WrongStep));
});
