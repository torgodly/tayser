<?php

declare(strict_types=1);

use App\Actions\Governance\CancelApproval;
use App\Actions\Governance\DecideApproval;
use App\Actions\Governance\RequestApproval;
use App\Enums\Governance\ApprovalDecision;
use App\Enums\Governance\ApprovalStatus;
use App\Enums\Identity\BankRole;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\TayserRole;
use App\Exceptions\Governance\ApprovalAlreadyPending;
use App\Exceptions\Governance\ProposalChangesNothing;
use App\Models\Merchant;
use App\Models\TayserOrganization;
use App\Support\Governance\Handlers\CashSwitchChangeHandler;
use Illuminate\Auth\Access\AuthorizationException;
use Tests\Support\FakeAmountChange;
use Tests\Support\FakeSubjectBoundHandler;

beforeEach(function (): void {
    $this->tayser = TayserOrganization::factory()->create();
    $this->handler = new FakeSubjectBoundHandler;
    app()->instance(CashSwitchChangeHandler::class, $this->handler);
    $this->owner = staffMember(MerchantRole::Owner);
    $this->merchant = $this->owner->organization;
});

it('passes the subject to the handler and routes the decision to another organization (M10)', function (): void {
    $request = RequestApproval::run($this->owner, new FakeAmountChange(500), 'New account', $this->merchant);

    expect($request->subject?->is($this->merchant))->toBeTrue()
        ->and($request->organization->is($this->merchant))->toBeTrue()
        ->and($request->approverOrganization->is($this->tayser))->toBeTrue()
        ->and($request->current_values)->toBe(['amount' => 2000])
        ->and(collect($this->handler->seen)->every(fn (array $call): bool => $call[1]?->is($this->merchant) === true))->toBeTrue();
});

it('lets Tayser decide a merchant\'s request, with the approver depending on the amount', function (): void {
    $small = RequestApproval::run($this->owner, new FakeAmountChange(500), 'Small', $this->merchant);
    $finance = staffMember(TayserRole::Finance, $this->tayser);
    $manager = staffMember(TayserRole::GeneralManager, $this->tayser);

    expect(DecideApproval::run($finance, $small, ApprovalDecision::Approve)->status)->toBe(ApprovalStatus::Approved)
        ->and($this->merchant->refresh()->rate_bps)->toBe(500);

    $large = RequestApproval::run($this->owner, new FakeAmountChange(1500), 'Large', $this->merchant);

    expect(fn () => DecideApproval::run($finance, $large, ApprovalDecision::Approve))->toThrow(AuthorizationException::class)
        ->and(DecideApproval::run($manager, $large, ApprovalDecision::Approve)->status)->toBe(ApprovalStatus::Approved)
        ->and($this->merchant->refresh()->rate_bps)->toBe(1500);
});

it('keeps deciding inside the approver organization', function (): void {
    $request = RequestApproval::run($this->owner, new FakeAmountChange(500), 'Small', $this->merchant);
    $colleague = staffMember(MerchantRole::Owner, $this->merchant);

    expect(fn () => DecideApproval::run($colleague, $request, ApprovalDecision::Approve))
        ->toThrow(fn (AuthorizationException $denied) => expect($denied->status())->toBeNull())
        ->and(fn () => DecideApproval::run(staffMember(BankRole::Manager), $request, ApprovalDecision::Approve))
        ->toThrow(fn (AuthorizationException $denied) => expect($denied->status())->toBe(404))
        ->and(fn () => DecideApproval::run(staffMember(MerchantRole::Owner), $request, ApprovalDecision::Approve))
        ->toThrow(fn (AuthorizationException $denied) => expect($denied->status())->toBe(404));
});

it('lets the handler refuse proposers and invalid proposals, and keeps one pending per subject', function (): void {
    $otherMerchant = Merchant::factory()->create();

    expect(fn () => RequestApproval::run($this->owner, new FakeAmountChange(500), 'Not mine', $otherMerchant))->toThrow(AuthorizationException::class)
        ->and(fn () => RequestApproval::run($this->owner, new FakeAmountChange(2000), 'Same', $this->merchant))->toThrow(ProposalChangesNothing::class);

    RequestApproval::run($this->owner, new FakeAmountChange(500), 'First', $this->merchant);
    expect(fn () => RequestApproval::run($this->owner, new FakeAmountChange(700), 'Second', $this->merchant))->toThrow(ApprovalAlreadyPending::class);
});

it('lets the requester withdraw a cross-organization request', function (): void {
    $request = RequestApproval::run($this->owner, new FakeAmountChange(500), 'Small', $this->merchant);

    expect(CancelApproval::run($this->owner, $request)->status)->toBe(ApprovalStatus::Cancelled);
});
