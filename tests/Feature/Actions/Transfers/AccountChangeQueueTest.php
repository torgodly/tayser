<?php

declare(strict_types=1);

use App\Actions\Transfers\ConfirmAccountBeneficiary;
use App\Actions\Transfers\ListAccountChangeRequests;
use App\Actions\Transfers\ShowAccountChangeRequest;
use App\Actions\Transfers\VerifyAccountOwnership;
use App\Contracts\Transfers\MerchantTransfersPaused;
use App\Data\Transfers\AccountChangeCriteria;
use App\Enums\Identity\BankRole;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\TayserRole;
use App\Models\AccountChangeRequest;
use App\Models\Bank;
use App\States\Transfers\Active;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Tests\Support\Onboarding;

beforeEach(function (): void {
    $this->bank = Bank::factory()->create();
    $this->officer = staffMember(BankRole::CollectionOfficer, $this->bank);
});

it('confirms the onboarding account through the same two sides before any transfer (GS1-03)', function (): void {
    $application = Onboarding::approved($this->bank);
    $merchant = $application->merchant;
    $request = $merchant->accountChangeRequests()->sole();
    $pause = app(MerchantTransfersPaused::class);

    expect($pause->isPausedFor($merchant))->toBeTrue()
        ->and($request->previous_account_id)->toBeNull();

    VerifyAccountOwnership::run(staffMember(TayserRole::Operations), $request);
    ConfirmAccountBeneficiary::run($this->officer, $request);

    expect($request->refresh()->status)->toBeInstanceOf(Active::class)
        ->and($pause->payableAccount($merchant)?->bank->is($this->bank))->toBeTrue();
});

it('shows the bank the requests waiting for it, with the KPI counts (B-6.2)', function (): void {
    $waiting = AccountChangeRequest::factory()->atBank()->create(['bank_id' => $this->bank->id]);
    AccountChangeRequest::factory()->atTayser()->create(['bank_id' => $this->bank->id]);
    AccountChangeRequest::factory()->atBank()->create();

    $queue = ListAccountChangeRequests::run($this->officer);

    expect($queue->requests->total())->toBe(1)
        ->and($queue->requests->items()[0]->is($waiting))->toBeTrue()
        ->and($queue->awaitingBank)->toBe(1)
        ->and($queue->awaitingTayser)->toBe(1)
        ->and($queue->confirmedThisMonth)->toBe(0)
        ->and(ListAccountChangeRequests::run($this->officer, new AccountChangeCriteria('tayser_review'))->requests->total())->toBe(1)
        ->and(ListAccountChangeRequests::run(staffMember(TayserRole::Operations))->requests->total())->toBe(1)
        ->and(fn () => new AccountChangeCriteria('nope'))->toThrow(InvalidArgumentException::class);
});

it('shows an empty queue and loads a page in a fixed number of queries', function (): void {
    expect(ListAccountChangeRequests::run($this->officer)->requests->total())->toBe(0);

    AccountChangeRequest::factory()->count(2)->atBank()->create(['bank_id' => $this->bank->id]);
    $touch = fn () => collect(ListAccountChangeRequests::run($this->officer)->requests->items())
        ->each(fn (AccountChangeRequest $r) => [$r->merchant->trade_name, $r->account->maskedIban(), $r->previousAccount?->iban_last4, $r->bank->name]);
    $touch();
    DB::enableQueryLog();
    $touch();
    $baseline = count(DB::getQueryLog());
    AccountChangeRequest::factory()->count(5)->atBank()->create(['bank_id' => $this->bank->id]);
    DB::flushQueryLog();
    $touch();

    expect(count(DB::getQueryLog()))->toBe($baseline);
});

it('keeps each party to its own requests: other banks and merchants get 404, sellers are refused', function (): void {
    $request = AccountChangeRequest::factory()->atBank()->create(['bank_id' => $this->bank->id]);
    $owner = staffMember(MerchantRole::Owner, $request->merchant);

    expect(ShowAccountChangeRequest::run($owner, $request)->relationLoaded('account'))->toBeTrue()
        ->and(ShowAccountChangeRequest::run($this->officer, $request)->is($request))->toBeTrue()
        ->and(ListAccountChangeRequests::run($owner)->requests->total())->toBe(1)
        ->and(fn () => ShowAccountChangeRequest::run(staffMember(BankRole::CollectionOfficer), $request))->toThrow(fn (AuthorizationException $denied) => expect($denied->status())->toBe(404))
        ->and(fn () => ShowAccountChangeRequest::run(staffMember(MerchantRole::Owner), $request))->toThrow(fn (AuthorizationException $denied) => expect($denied->status())->toBe(404))
        ->and(fn () => ListAccountChangeRequests::run(staffMember(BankRole::ActivationOfficer, $this->bank)))->toThrow(AuthorizationException::class);
});
