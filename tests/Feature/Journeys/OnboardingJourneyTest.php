<?php

declare(strict_types=1);

use App\Actions\Identity\AcceptInvitation;
use App\Actions\Organizations\AcceptMerchantAgreement;
use App\Actions\Organizations\ApproveMerchantApplication;
use App\Actions\Organizations\ChangeBranchStatus;
use App\Actions\Organizations\SendApplicantCode;
use App\Actions\Transfers\ConfirmAccountBeneficiary;
use App\Actions\Transfers\ConfirmAccountChangeCode;
use App\Actions\Transfers\RequestAccountChange;
use App\Actions\Transfers\VerifyAccountOwnership;
use App\Contracts\Transfers\MerchantTransfersPaused;
use App\Data\Transfers\TransferAccountDetails;
use App\Enums\Identity\BankRole;
use App\Enums\Identity\OtpPurpose;
use App\Enums\Identity\UserStatus;
use App\Enums\Organizations\BranchStatus;
use App\Enums\Organizations\MerchantStatus;
use App\Models\Bank;
use App\Models\MerchantApplication;
use App\Models\MerchantTransfer;
use App\Models\TayserOrganization;
use App\States\Transfers\MerchantTransferStatus\Received;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Collections;
use Tests\Support\Journeys;
use Tests\Support\Onboarding;
use Tests\Support\Orders;

/**
 * GS1 and GS9 end to end: a store applies, is approved by operations, its transfer account is
 * checked by Tayser and confirmed by its bank, the applicant accepts the agreement and the owner
 * joins. The owner then moves the transfer account to another bank (code, Tayser's ownership
 * check, the new bank's confirmation); transfers pause meanwhile, and the first transfer after it
 * is paid into the new account.
 */
beforeEach(function (): void {
    Notification::fake();
    Storage::fake('local');
    TayserOrganization::factory()->create();
    $this->accountBank = Bank::factory()->create();
    $this->newBank = Bank::factory()->create();
    $this->operations = Onboarding::operations();
});

it('onboards a store and pays its first transfer into the account it changed to (GS1, GS9)', function (): void {
    Journeys::day('2026-09-20 10:00');
    $application = Onboarding::submit(MerchantApplication::factory()->completed($this->accountBank)->create()); // GS1-01
    $application = ApproveMerchantApplication::run($this->operations, $application, 2000); // GS1-02
    $merchant = $application->merchant;
    $onboardingAccount = $merchant->accountChangeRequests()->sole();
    VerifyAccountOwnership::run($this->operations, $onboardingAccount);
    ConfirmAccountBeneficiary::run(staffMember(BankRole::CollectionOfficer, $this->accountBank), $onboardingAccount->refresh());

    $applicant = Onboarding::applicant($application);
    SendApplicantCode::run($applicant, $application->refresh(), OtpPurpose::MerchantAgreement);
    AcceptMerchantAgreement::run($applicant, $application, lastSmsCode($application->owner_phone)); // GS1-04
    $owner = AcceptInvitation::run($merchant->users()->sole()->invitations()->sole(), 'a-long-new-password');
    $pause = app(MerchantTransfersPaused::class);

    expect($merchant->refresh()->status)->toBe(MerchantStatus::Active)
        ->and($owner->status)->toBe(UserStatus::Active)
        ->and($pause->isPausedFor($merchant))->toBeFalse()
        ->and($pause->payableAccount($merchant)?->bank_id)->toBe($this->accountBank->id);

    // GS9: the owner moves the account to another bank.
    Journeys::day('2026-10-01 10:00');
    $change = RequestAccountChange::run($owner, $merchant, new TransferAccountDetails($this->newBank, Onboarding::iban('77'), Onboarding::LEGAL_NAME));
    $change = ConfirmAccountChangeCode::run($owner, $change, lastSmsCode($owner->phone->formatE164()));
    expect($pause->isPausedFor($merchant))->toBeTrue();
    VerifyAccountOwnership::run($this->operations, $change);
    ConfirmAccountBeneficiary::run(staffMember(BankRole::CollectionOfficer, $this->newBank), $change->refresh());
    expect($pause->isPausedFor($merchant))->toBeFalse()
        ->and($pause->payableAccount($merchant)?->bank_id)->toBe($this->newBank->id);

    // The store opens a branch, sells on installments and is paid into the new account.
    $branch = $merchant->branches()->firstOrFail();
    ChangeBranchStatus::run($owner, $branch, BranchStatus::Active);
    $customersBank = Collections::bank();
    Journeys::day('2026-10-10 12:00');
    Collections::plan(Collections::customer($customersBank), $branch->refresh(), Orders::phone($branch));
    Journeys::day('2026-10-25 06:10', 'deductions:run-days');
    Journeys::day('2026-11-01 07:10', 'transfers:run-transfer-day');

    $transfer = MerchantTransfer::query()->sole();
    expect($transfer->status)->toBeInstanceOf(Received::class)
        ->and($transfer->amount)->toBe(375_000)
        ->and($transfer->transfer_account_id)->toBe($pause->payableAccount($merchant)?->id)
        ->and(Journeys::booksBalance('merchant', 'bank', 'tayser'))->toBeTrue();
});
