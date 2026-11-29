<?php

declare(strict_types=1);

use App\Actions\Deductions\ShowDeductionDashboard;
use App\Enums\Identity\BankRole;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\TayserRole;
use App\Models\Bank;
use App\Models\DeductionBatch;
use App\Models\InstallmentPlan;
use App\Models\MerchantTransfer;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Tests\Support\PolicyMatrix;

beforeEach(function (): void {
    $this->bank = Bank::factory()->create();
    $this->batch = DeductionBatch::factory()->for($this->bank)->create();
    $this->transfer = MerchantTransfer::factory()->for($this->bank)->create();
    $this->plan = InstallmentPlan::factory()->create(['bank_id' => $this->bank->id]);
});

it('lets the bank collection staff work their own deductions and Tayser only watch (bank-web.md §1.1)', function (Closure $actor, string $view, string $manage, string $close): void {
    $user = $actor($this->bank);

    expect(PolicyMatrix::outcome($user, 'view', $this->batch))->toBe($view)
        ->and(PolicyMatrix::outcome($user, 'manage', $this->batch))->toBe($manage)
        ->and(PolicyMatrix::outcome($user, 'closeMonth', [DeductionBatch::class, $this->bank]))->toBe($close);
})->with([
    'collection officer' => [PolicyMatrix::actor(BankRole::CollectionOfficer), 'allow', 'allow', 'allow'],
    'bank manager' => [PolicyMatrix::actor(BankRole::Manager), 'allow', 'allow', 'allow'],
    'activation officer' => [PolicyMatrix::actor(BankRole::ActivationOfficer), 'deny', 'deny', 'deny'],
    'suspended collection officer' => [PolicyMatrix::actor(BankRole::CollectionOfficer, suspended: true), 'deny', 'deny', 'deny'],
    'another bank' => [PolicyMatrix::actor(BankRole::CollectionOfficer, 'other'), 'missing', 'missing', 'missing'],
    'Tayser operations' => [PolicyMatrix::actor(TayserRole::Operations), 'allow', 'deny', 'deny'],
    'Tayser content' => [PolicyMatrix::actor(TayserRole::Content), 'deny', 'deny', 'deny'],
    'merchant owner' => [PolicyMatrix::actor(MerchantRole::Owner), 'missing', 'missing', 'missing'],
]);

it('lets the bank execute its transfers, the store owner see its own and Tayser finance watch (B-6.1, MW-6.3)', function (Closure $actor, string $view, string $execute): void {
    $user = $actor($this->bank);

    expect(PolicyMatrix::outcome($user, 'view', $this->transfer))->toBe($view)
        ->and(PolicyMatrix::outcome($user, 'execute', $this->transfer))->toBe($execute);
})->with([
    'collection officer' => [PolicyMatrix::actor(BankRole::CollectionOfficer), 'allow', 'allow'],
    'activation officer' => [PolicyMatrix::actor(BankRole::ActivationOfficer), 'deny', 'deny'],
    'another bank' => [PolicyMatrix::actor(BankRole::CollectionOfficer, 'other'), 'missing', 'missing'],
    'Tayser finance' => [PolicyMatrix::actor(TayserRole::Finance), 'allow', 'deny'],
    'Tayser support' => [PolicyMatrix::actor(TayserRole::Support), 'deny', 'deny'],
    'another store' => [PolicyMatrix::actor(MerchantRole::Owner), 'missing', 'missing'],
]);

it('shows the transfer to its own store owner but not to its sellers', function (): void {
    $owner = User::factory()->withRole(MerchantRole::Owner, $this->transfer->merchant)->create();
    $seller = User::factory()->withRole(MerchantRole::Seller, $this->transfer->merchant)->create();

    expect(PolicyMatrix::outcome($owner, 'view', $this->transfer))->toBe('allow')
        ->and(PolicyMatrix::outcome($owner, 'execute', $this->transfer))->toBe('deny')
        ->and(PolicyMatrix::outcome($seller, 'view', $this->transfer))->toBe('deny');
});

it('shows a plan to its store finance, its bank and Tayser, and nobody else', function (Closure $actor, string $view): void {
    expect(PolicyMatrix::outcome($actor($this->bank), 'view', $this->plan))->toBe($view);
})->with([
    'collection officer' => [PolicyMatrix::actor(BankRole::CollectionOfficer), 'allow'],
    'activation officer' => [PolicyMatrix::actor(BankRole::ActivationOfficer), 'allow'],
    'another bank' => [PolicyMatrix::actor(BankRole::Manager, 'other'), 'missing'],
    'Tayser operations' => [PolicyMatrix::actor(TayserRole::Operations), 'allow'],
    'another store' => [PolicyMatrix::actor(MerchantRole::Owner), 'missing'],
]);

it('shows a plan to the owner, and branch-bound staff only at their branch', function (): void {
    $merchant = $this->plan->merchant;
    $owner = User::factory()->withRole(MerchantRole::Owner, $merchant)->create();
    $manager = User::factory()->withRole(MerchantRole::BranchManager, $merchant)->inBranch($this->plan->order->branch)->create();

    expect(PolicyMatrix::outcome($owner, 'view', $this->plan))->toBe('allow')
        ->and(PolicyMatrix::outcome($manager, 'view', $this->plan))->toBe('deny');
});

it('refuses another bank the dashboard through the action itself', function (): void {
    $other = User::factory()->withRole(BankRole::CollectionOfficer, Bank::factory()->create())->create();

    expect(fn () => ShowDeductionDashboard::run($other, $this->bank, CarbonImmutable::now()))->toThrow(AuthorizationException::class);
});
