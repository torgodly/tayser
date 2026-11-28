<?php

declare(strict_types=1);

use App\Actions\Customers\ConfirmSalaryUpdate;
use App\Actions\Customers\RejectSalaryUpdate;
use App\Actions\Customers\RequestSalaryUpdate;
use App\Enums\Customers\CustomerRefusalReason;
use App\Enums\Customers\SalaryUpdateSource;
use App\Enums\Customers\SalaryUpdateStatus;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\BankRole;
use App\Enums\Identity\TayserRole;
use App\Exceptions\Customers\CustomerActionRefused;
use App\Models\AuditEntry;
use App\Models\Bank;
use App\Models\Customer;
use App\Support\Money\Lyd;
use Illuminate\Auth\Access\AuthorizationException;

beforeEach(function (): void {
    $this->bank = Bank::factory()->create();
    $this->officer = staffMember(BankRole::ActivationOfficer, $this->bank);
    $this->customer = Customer::factory()->active($this->bank, 3_000_000)->create();
});

function refusedFor(CustomerRefusalReason $reason): Closure
{
    return fn (CustomerActionRefused $refused) => expect($refused->reason)->toBe($reason);
}

it('records a customer\'s new salary and changes nothing before the bank confirms (GS11-01)', function (): void {
    $update = RequestSalaryUpdate::run($this->customer, Lyd::of('2600'));

    expect($update->status)->toBe(SalaryUpdateStatus::Pending)
        ->and($update->source)->toBe(SalaryUpdateSource::Customer)
        ->and($update->previous_salary_amount)->toBe(3_000_000)
        ->and($this->customer->refresh()->bank_salary_amount)->toBe(3_000_000)
        ->and($this->customer->monthlyLimit()->equals(Lyd::of('990')))->toBeTrue()
        ->and(AuditEntry::query()->where('event', AuditEvent::SalaryUpdateRequested->value)->sole()->organization_id)->toBe($this->bank->id);
});

it('recalculates the available amount once the bank confirms: 3,000 → 2,600 gives 990 → 858 (B-3.2)', function (): void {
    $update = RequestSalaryUpdate::run($this->customer, Lyd::of('2600'), SalaryUpdateSource::Bank);

    $confirmed = ConfirmSalaryUpdate::run($this->officer, $update);

    expect($confirmed->status)->toBe(SalaryUpdateStatus::Confirmed)
        ->and($confirmed->previous_available_amount)->toBe(990_000)
        ->and($confirmed->new_available_amount)->toBe(858_000)
        ->and($confirmed->decided_by_id)->toBe($this->officer->id)
        ->and($this->customer->refresh()->monthlyLimit()->equals(Lyd::of('858')))->toBeTrue()
        ->and(sms()->sent())->toHaveCount(1)
        ->and(sms()->lastMessageTo($this->customer->phone->formatE164()))->toContain('858.00 د.ل');
});

it('lets the bank confirm with its own figure, which wins over the customer\'s', function (): void {
    $update = RequestSalaryUpdate::run($this->customer, Lyd::of('3500'));

    $confirmed = ConfirmSalaryUpdate::run($this->officer, $update, Lyd::of('3300'));

    expect($confirmed->confirmed_salary_amount)->toBe(3_300_000)
        ->and($this->customer->refresh()->bank_salary_amount)->toBe(3_300_000)
        ->and($this->customer->monthlyLimit()->equals(Lyd::of('1089')))->toBeTrue();
});

it('keeps the previous salary with a documented reason', function (): void {
    $update = RequestSalaryUpdate::run($this->customer, Lyd::of('4000'));

    expect(fn () => RejectSalaryUpdate::run($this->officer, $update, 'no'))->toThrow(refusedFor(CustomerRefusalReason::NoteRequired));

    $rejected = RejectSalaryUpdate::run($this->officer, $update, 'ملف المرتبات لم يتغيّر');
    expect($rejected->status)->toBe(SalaryUpdateStatus::Rejected)
        ->and($rejected->decision_reason)->toBe('ملف المرتبات لم يتغيّر')
        ->and($this->customer->refresh()->bank_salary_amount)->toBe(3_000_000)
        ->and(fn () => ConfirmSalaryUpdate::run($this->officer, $rejected))->toThrow(refusedFor(CustomerRefusalReason::SalaryUpdateDecided))
        ->and(fn () => RejectSalaryUpdate::run($this->officer, $rejected, 'twice over'))->toThrow(refusedFor(CustomerRefusalReason::SalaryUpdateDecided));
});

it('refuses a second pending update, an unchanged salary, an inactive customer and invalid amounts', function (): void {
    RequestSalaryUpdate::run($this->customer, Lyd::of('2600'));

    expect(fn () => RequestSalaryUpdate::run($this->customer, Lyd::of('2700')))->toThrow(refusedFor(CustomerRefusalReason::SalaryUpdatePending))
        ->and(fn () => RequestSalaryUpdate::run(Customer::factory()->active($this->bank)->create(), Lyd::of('2400')))->toThrow(refusedFor(CustomerRefusalReason::SalaryUnchanged))
        ->and(fn () => RequestSalaryUpdate::run(Customer::factory()->pendingActivation($this->bank)->create(), Lyd::of('2400')))->toThrow(refusedFor(CustomerRefusalReason::NotActive))
        ->and(fn () => RequestSalaryUpdate::run($this->customer, Lyd::zero()))->toThrow(InvalidArgumentException::class);
});

it('lets only the customer\'s own bank with the salary permission decide', function (): void {
    $update = RequestSalaryUpdate::run($this->customer, Lyd::of('2600'));

    expect(fn () => ConfirmSalaryUpdate::run(staffMember(BankRole::CollectionOfficer, $this->bank), $update))->toThrow(AuthorizationException::class)
        ->and(fn () => ConfirmSalaryUpdate::run(staffMember(TayserRole::GeneralManager), $update))->toThrow(AuthorizationException::class)
        ->and(fn () => RejectSalaryUpdate::run(staffMember(BankRole::ActivationOfficer), $update, 'Other bank'))
        ->toThrow(fn (AuthorizationException $denied) => expect($denied->status())->toBe(404))
        ->and(ConfirmSalaryUpdate::run(staffMember(BankRole::Manager, $this->bank), $update)->status)->toBe(SalaryUpdateStatus::Confirmed);
});
