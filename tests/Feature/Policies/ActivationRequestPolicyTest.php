<?php

declare(strict_types=1);

use App\Enums\Identity\BankRole;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\TayserRole;
use App\Enums\Identity\UserStatus;
use App\Models\ActivationRequest;
use App\Models\Bank;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Tests\Support\PolicyMatrix as M;

beforeEach(function (): void {
    $this->bank = Bank::factory()->create();
    $this->assignee = staffMember(BankRole::ActivationOfficer, $this->bank);
    $this->request = ActivationRequest::factory()->for($this->bank)->underReview($this->assignee)->create();
});

it('decides every activation ability for every role; Tayser watches but never decides', function (Closure $actor, string $view, string $claim, string $assign, string $decide, string $list): void {
    $user = $actor($this->bank);

    expect([
        'view' => M::outcome($user, 'view', $this->request),
        'claim' => M::outcome($user, 'claim', $this->request),
        'assign' => M::outcome($user, 'assign', $this->request),
        'decide' => M::outcome($user, 'decide', $this->request),
        'viewAny' => Gate::forUser($user)->allows('viewAny', ActivationRequest::class) ? 'allow' : 'deny',
    ])->toBe(['view' => $view, 'claim' => $claim, 'assign' => $assign, 'decide' => $decide, 'viewAny' => $list]);
})->with([
    'colleague activation officer' => [M::actor(BankRole::ActivationOfficer), 'allow', 'allow', 'deny', 'deny', 'allow'],
    'bank manager' => [M::actor(BankRole::Manager), 'allow', 'allow', 'allow', 'deny', 'allow'],
    'collection officer' => [M::actor(BankRole::CollectionOfficer), 'deny', 'deny', 'deny', 'deny', 'deny'],
    'bank system admin' => [M::actor(BankRole::SystemAdmin), 'deny', 'deny', 'deny', 'deny', 'deny'],
    'suspended activation officer' => [M::actor(BankRole::ActivationOfficer, suspended: true), 'deny', 'deny', 'deny', 'deny', 'deny'],
    'other bank officer' => [M::actor(BankRole::ActivationOfficer, 'other'), 'missing', 'missing', 'missing', 'missing', 'allow'],
    'other bank manager' => [M::actor(BankRole::Manager, 'other'), 'missing', 'missing', 'missing', 'missing', 'allow'],
    'Tayser general manager' => [M::actor(TayserRole::GeneralManager), 'allow', 'deny', 'deny', 'deny', 'allow'],
    'Tayser operations' => [M::actor(TayserRole::Operations), 'allow', 'deny', 'deny', 'deny', 'allow'],
    'Tayser risk' => [M::actor(TayserRole::RiskCompliance), 'allow', 'deny', 'deny', 'deny', 'allow'],
    'Tayser finance' => [M::actor(TayserRole::Finance), 'deny', 'deny', 'deny', 'deny', 'deny'],
    'merchant owner' => [M::actor(MerchantRole::Owner), 'missing', 'missing', 'missing', 'missing', 'deny'],
    'merchant seller' => [M::actor(MerchantRole::Seller), 'missing', 'missing', 'missing', 'missing', 'deny'],
]);

it('lets the assigned officer decide, and nobody once they are suspended', function (): void {
    expect(M::outcome($this->assignee, 'decide', $this->request))->toBe('allow')
        ->and(M::outcome($this->assignee, 'assign', $this->request))->toBe('deny');

    $this->assignee->forceFill(['status' => UserStatus::Suspended])->save();
    expect(M::outcome(User::query()->findOrFail($this->assignee->id), 'decide', $this->request))->toBe('deny');
});
