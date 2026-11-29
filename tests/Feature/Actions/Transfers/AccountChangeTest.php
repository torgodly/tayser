<?php

declare(strict_types=1);

use App\Actions\Transfers\ConfirmAccountBeneficiary;
use App\Actions\Transfers\ConfirmAccountChangeCode;
use App\Actions\Transfers\RejectAccountChange;
use App\Actions\Transfers\RequestAccountChange;
use App\Actions\Transfers\VerifyAccountOwnership;
use App\Contracts\Transfers\MerchantTransfersPaused;
use App\Data\Transfers\TransferAccountDetails;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\BankRole;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\TayserRole;
use App\Enums\Transfers\AccountChangeRejectionReason;
use App\Enums\Transfers\TransferPauseReason;
use App\Exceptions\Identity\OtpInvalid;
use App\Exceptions\Identity\OtpResendTooSoon;
use App\Exceptions\Transfers\TransferRefused;
use App\Models\AccountChangeRequest;
use App\Models\AuditEntry;
use App\Models\Bank;
use App\Models\Branch;
use App\Models\Merchant;
use App\Models\TransferAccount;
use App\States\Transfers\Active;
use App\States\Transfers\BankConfirming;
use App\States\Transfers\PendingOtp;
use App\States\Transfers\Rejected;
use App\States\Transfers\TayserReview;
use Illuminate\Auth\Access\AuthorizationException;
use Tests\Support\Onboarding;

beforeEach(function (): void {
    $this->merchant = Merchant::factory()->create(['legal_name' => Onboarding::LEGAL_NAME]);
    $this->current = TransferAccount::factory()->usable()->create(['merchant_id' => $this->merchant->id]);
    $this->owner = staffMember(MerchantRole::Owner, $this->merchant);
    $this->owner->forceFill(['locale' => 'ar'])->save();
    $this->newBank = Bank::factory()->create();
    $this->operations = staffMember(TayserRole::Operations);
    $this->bankOfficer = staffMember(BankRole::CollectionOfficer, $this->newBank);
    $this->pause = app(MerchantTransfersPaused::class);
});

function newAccount(Bank $bank, string $holder = Onboarding::LEGAL_NAME, string $seed = '77'): TransferAccountDetails
{
    return new TransferAccountDetails($bank, Onboarding::iban($seed), $holder);
}

function confirmedByOwner(object $test): AccountChangeRequest
{
    $request = RequestAccountChange::run($test->owner, $test->merchant, newAccount($test->newBank));

    return ConfirmAccountChangeCode::run($test->owner, $request, lastSmsCode($test->owner->phone->formatE164()));
}

it('moves transfers only after the owner\'s code, Tayser\'s ownership check and the bank\'s confirmation (GS9-01)', function (): void {
    $request = RequestAccountChange::run($this->owner, $this->merchant, newAccount($this->newBank));

    expect($request->status)->toBeInstanceOf(PendingOtp::class)
        ->and($this->pause->isPausedFor($this->merchant))->toBeFalse();

    ConfirmAccountChangeCode::run($this->owner, $request, lastSmsCode($this->owner->phone->formatE164()));

    expect($request->refresh()->status)->toBeInstanceOf(TayserReview::class)
        ->and($this->pause->reasonFor($this->merchant))->toBe(TransferPauseReason::AccountChangePending)
        ->and($this->pause->payableAccount($this->merchant))->toBeNull()
        ->and($this->operations->notifications()->count())->toBe(1);

    VerifyAccountOwnership::run($this->operations, $request);

    expect($request->refresh()->status)->toBeInstanceOf(BankConfirming::class)
        ->and($request->account->tayser_verified_at)->not->toBeNull()
        ->and($this->bankOfficer->notifications()->count())->toBe(1)
        ->and($this->current->refresh()->is_active)->toBeTrue();

    ConfirmAccountBeneficiary::run($this->bankOfficer, $request);

    expect($request->refresh()->status)->toBeInstanceOf(Active::class)
        ->and($this->current->refresh()->is_active)->toBeFalse()
        ->and($this->pause->isPausedFor($this->merchant))->toBeFalse()
        ->and($this->pause->payableAccount($this->merchant)?->is($request->account))->toBeTrue()
        ->and(sms()->lastMessageTo($this->owner->phone->formatE164()))->toContain($request->account->iban_last4)
        ->and(AuditEntry::query()->where('event', AuditEvent::AccountBeneficiaryConfirmed->value)->sole()->properties['after'])->not->toHaveKey('iban');
});

it('keeps the old account when the bank rejects an account in another person\'s name (GS9-02)', function (): void {
    $request = confirmedByOwner($this);
    VerifyAccountOwnership::run($this->operations, $request);

    RejectAccountChange::run($this->bankOfficer, $request, AccountChangeRejectionReason::HolderMismatch);

    expect($request->refresh()->status)->toBeInstanceOf(Rejected::class)
        ->and($request->rejectedBy->is($this->bankOfficer))->toBeTrue()
        ->and($this->current->refresh()->is_active)->toBeTrue()
        ->and($this->pause->payableAccount($this->merchant)?->is($this->current))->toBeTrue()
        ->and(sms()->lastMessageTo($this->owner->phone->formatE164()))->toContain('باسم شخص آخر')
        ->and($this->operations->notifications()->count())->toBe(2);
});

it('lets Tayser reject during its check, and refuses to verify a holder who is not the registered name (GS1-05)', function (): void {
    $request = confirmedByOwner($this);
    $request->account->forceFill(['holder_name' => 'محمد علي'])->save();

    expect(fn () => VerifyAccountOwnership::run($this->operations, $request))->toThrow(TransferRefused::class, 'holder_mismatch')
        ->and(fn () => RejectAccountChange::run($this->operations, $request, AccountChangeRejectionReason::Other))->toThrow(TransferRefused::class, 'note_required');

    RejectAccountChange::run($this->operations, $request, AccountChangeRejectionReason::Other, 'الحساب غير مطابق');

    expect($request->refresh()->status)->toBeInstanceOf(Rejected::class)->and($this->pause->isPausedFor($this->merchant))->toBeFalse();
});

it('refuses a holder other than the store, the current account again, and a second change under way', function (): void {
    expect(fn () => RequestAccountChange::run($this->owner, $this->merchant, newAccount($this->newBank, 'محمد علي')))->toThrow(TransferRefused::class, 'holder_mismatch')
        ->and(fn () => RequestAccountChange::run($this->owner, $this->merchant, new TransferAccountDetails($this->newBank, $this->current->iban, Onboarding::LEGAL_NAME)))->toThrow(TransferRefused::class, 'same_account');

    confirmedByOwner($this);
    $this->travel(1)->minutes();

    expect(fn () => RequestAccountChange::run($this->owner, $this->merchant, newAccount($this->newBank, seed: '88')))->toThrow(TransferRefused::class, 'account_change_open');
});

it('replaces an unconfirmed request with new details, and refuses a wrong code', function (): void {
    $first = RequestAccountChange::run($this->owner, $this->merchant, newAccount($this->newBank));
    $this->travel(1)->minutes();
    $second = RequestAccountChange::run($this->owner, $this->merchant, newAccount($this->newBank, seed: '88'));

    expect($second->is($first))->toBeTrue()
        ->and($second->account->refresh()->isSameAccountAs(Onboarding::iban('88')))->toBeTrue()
        ->and(fn () => ConfirmAccountChangeCode::run($this->owner, $second, '000000'))->toThrow(OtpInvalid::class)
        ->and($second->refresh()->status)->toBeInstanceOf(PendingOtp::class);
});

it('keeps the first details when new ones are sent before a new code may go out, so the first code never confirms them (L3)', function (): void {
    $first = RequestAccountChange::run($this->owner, $this->merchant, newAccount($this->newBank));
    $code = lastSmsCode($this->owner->phone->formatE164());

    expect(fn () => RequestAccountChange::run($this->owner, $this->merchant, newAccount($this->newBank, seed: '88')))->toThrow(OtpResendTooSoon::class)
        ->and($first->account->refresh()->isSameAccountAs(Onboarding::iban('77')))->toBeTrue();

    $confirmed = ConfirmAccountChangeCode::run($this->owner, $first, $code);
    expect($confirmed->status)->toBeInstanceOf(TayserReview::class)
        ->and($confirmed->account->refresh()->isSameAccountAs(Onboarding::iban('77')))->toBeTrue();
});

it('confirms replaced details only with the code sent for them (L3)', function (): void {
    $first = RequestAccountChange::run($this->owner, $this->merchant, newAccount($this->newBank));
    $oldCode = lastSmsCode($this->owner->phone->formatE164());
    $this->travel(1)->minutes();
    $second = RequestAccountChange::run($this->owner, $this->merchant, newAccount($this->newBank, seed: '88'));
    $newCode = lastSmsCode($this->owner->phone->formatE164());

    expect($second->otp_challenge_id)->not->toBe($first->otp_challenge_id)
        ->and(fn () => ConfirmAccountChangeCode::run($this->owner, $first, $oldCode === $newCode ? '000000' : $oldCode))->toThrow(OtpInvalid::class)
        ->and(ConfirmAccountChangeCode::run($this->owner, $first, $newCode)->status)->toBeInstanceOf(TayserReview::class);
});

it('refuses steps out of order', function (): void {
    $request = confirmedByOwner($this);

    expect(fn () => ConfirmAccountBeneficiary::run($this->bankOfficer, $request))->toThrow(TransferRefused::class, 'wrong_step')
        ->and(fn () => ConfirmAccountChangeCode::run($this->owner, $request, '123456'))->toThrow(TransferRefused::class, 'wrong_step');

    VerifyAccountOwnership::run($this->operations, $request);

    expect(fn () => VerifyAccountOwnership::run($this->operations, $request->refresh()))->toThrow(TransferRefused::class, 'wrong_step');
});

it('lets only the owner request, Tayser operations verify and the new account\'s bank confirm', function (): void {
    $branch = Branch::factory()->for($this->merchant)->create();

    expect(fn () => RequestAccountChange::run(staffMember(MerchantRole::BranchManager, branch: $branch), $this->merchant, newAccount($this->newBank)))->toThrow(AuthorizationException::class)
        ->and(fn () => RequestAccountChange::run(staffMember(MerchantRole::Owner), $this->merchant, newAccount($this->newBank)))->toThrow(fn (AuthorizationException $denied) => expect($denied->status())->toBe(404));

    $request = confirmedByOwner($this);

    expect(fn () => VerifyAccountOwnership::run(staffMember(TayserRole::Finance), $request))->toThrow(AuthorizationException::class)
        ->and(fn () => VerifyAccountOwnership::run($this->owner, $request))->toThrow(AuthorizationException::class)
        ->and(fn () => VerifyAccountOwnership::run($this->bankOfficer, $request))->toThrow(AuthorizationException::class);

    VerifyAccountOwnership::run($this->operations, $request);

    expect(fn () => ConfirmAccountBeneficiary::run(staffMember(BankRole::CollectionOfficer), $request))->toThrow(fn (AuthorizationException $denied) => expect($denied->status())->toBe(404))
        ->and(fn () => ConfirmAccountBeneficiary::run(staffMember(BankRole::ActivationOfficer, $this->newBank), $request))->toThrow(AuthorizationException::class)
        ->and(fn () => ConfirmAccountBeneficiary::run($this->operations, $request))->toThrow(AuthorizationException::class)
        ->and(ConfirmAccountBeneficiary::run(staffMember(BankRole::Manager, $this->newBank), $request)->status)->toBeInstanceOf(Active::class);
});

it('pauses transfers for a merchant with no account confirmed by both sides (GS1-03)', function (): void {
    $fresh = Merchant::factory()->create();
    TransferAccount::factory()->tayserVerified()->create(['merchant_id' => $fresh->id, 'is_active' => true]);

    expect($this->pause->reasonFor($fresh))->toBe(TransferPauseReason::NoConfirmedAccount)
        ->and($this->pause->reasonFor($this->merchant))->toBeNull();
});
