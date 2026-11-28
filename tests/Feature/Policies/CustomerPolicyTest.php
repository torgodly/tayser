<?php

declare(strict_types=1);

use App\Enums\Identity\BankRole;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\TayserRole;
use App\Models\Bank;
use App\Models\Customer;
use Illuminate\Support\Facades\Gate;
use Tests\Support\PolicyMatrix as M;

beforeEach(function (): void {
    $this->bank = Bank::factory()->create();
    $this->customer = Customer::factory()->active($this->bank)->create();
});

it('decides every customer ability for every role', function (Closure $actor, string $view, string $suspend, string $salary, string $list): void {
    $user = $actor($this->bank);

    expect([
        'view' => M::outcome($user, 'view', $this->customer),
        'suspend' => M::outcome($user, 'suspend', $this->customer),
        'reinstate' => M::outcome($user, 'reinstate', $this->customer),
        'salary' => M::outcome($user, 'decideSalaryUpdate', $this->customer),
        'viewAny' => Gate::forUser($user)->allows('viewAny', Customer::class) ? 'allow' : 'deny',
    ])->toBe(['view' => $view, 'suspend' => $suspend, 'reinstate' => $suspend, 'salary' => $salary, 'viewAny' => $list]);
})->with([
    'bank manager' => [M::actor(BankRole::Manager), 'allow', 'allow', 'allow', 'allow'],
    'activation officer' => [M::actor(BankRole::ActivationOfficer), 'allow', 'allow', 'allow', 'allow'],
    'collection officer' => [M::actor(BankRole::CollectionOfficer), 'allow', 'deny', 'deny', 'allow'],
    'bank system admin' => [M::actor(BankRole::SystemAdmin), 'deny', 'deny', 'deny', 'deny'],
    'suspended activation officer' => [M::actor(BankRole::ActivationOfficer, suspended: true), 'deny', 'deny', 'deny', 'deny'],
    'other bank manager' => [M::actor(BankRole::Manager, 'other'), 'missing', 'missing', 'missing', 'allow'],
    'other bank officer' => [M::actor(BankRole::ActivationOfficer, 'other'), 'missing', 'missing', 'missing', 'allow'],
    'Tayser general manager' => [M::actor(TayserRole::GeneralManager), 'allow', 'deny', 'deny', 'allow'],
    'Tayser operations' => [M::actor(TayserRole::Operations), 'allow', 'deny', 'deny', 'allow'],
    'Tayser risk' => [M::actor(TayserRole::RiskCompliance), 'allow', 'deny', 'deny', 'allow'],
    'Tayser support' => [M::actor(TayserRole::Support), 'allow', 'deny', 'deny', 'allow'],
    'Tayser finance' => [M::actor(TayserRole::Finance), 'deny', 'deny', 'deny', 'deny'],
    'Tayser content' => [M::actor(TayserRole::Content), 'deny', 'deny', 'deny', 'deny'],
    'merchant owner' => [M::actor(MerchantRole::Owner), 'missing', 'missing', 'missing', 'deny'],
    'merchant branch manager' => [M::actor(MerchantRole::BranchManager), 'missing', 'missing', 'missing', 'deny'],
    'merchant seller' => [M::actor(MerchantRole::Seller), 'missing', 'missing', 'missing', 'deny'],
]);

it('hides a customer who has no bank yet from every bank, not from Tayser', function (): void {
    $registered = Customer::factory()->create();

    expect(M::outcome(M::actor(BankRole::Manager)($this->bank), 'view', $registered))->toBe('missing')
        ->and(M::outcome(M::actor(TayserRole::Operations)($this->bank), 'view', $registered))->toBe('allow');
});
