<?php

declare(strict_types=1);

use App\Actions\Organizations\AcceptMerchantAgreement;
use App\Actions\Organizations\ApproveMerchantApplication;
use App\Actions\Organizations\RejectMerchantApplication;
use App\Actions\Organizations\RequestApplicationMissingItems;
use App\Actions\Organizations\ResumeRejectedApplication;
use App\Actions\Organizations\SendApplicantCode;
use App\Actions\Organizations\SubmitMerchantApplication;
use App\Actions\Organizations\UploadApplicationDocument;
use App\Data\Organizations\MissingItem;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\BankRole;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\OtpPurpose;
use App\Enums\Identity\TayserRole;
use App\Enums\Identity\UserStatus;
use App\Enums\Organizations\ApplicationConsent;
use App\Enums\Organizations\ApplicationDocumentType;
use App\Enums\Organizations\ApplicationRejectionReason;
use App\Enums\Organizations\BranchStatus;
use App\Enums\Organizations\MerchantStatus;
use App\Exceptions\Identity\OtpExpired;
use App\Exceptions\Identity\OtpInvalid;
use App\Exceptions\Organizations\OnboardingRefused;
use App\Models\AuditEntry;
use App\Models\Bank;
use App\Models\Merchant;
use App\Models\MerchantApplication;
use App\Models\User;
use App\States\Organizations\Activated;
use App\States\Organizations\Approved;
use App\States\Organizations\Draft;
use App\States\Organizations\MissingInfo;
use App\States\Organizations\Rejected;
use App\States\Organizations\Submitted;
use App\States\Transfers\TayserReview;
use Illuminate\Auth\Access\AuthorizationException;
use Tests\Support\Onboarding;

beforeEach(function (): void {
    $this->operations = Onboarding::operations();
    $this->bank = Bank::factory()->create();
});

it('submits a complete application with every consent and the owner\'s code, due in two business days (MW-0.4 8.2)', function (): void {
    $this->travelTo('2026-11-26 10:00:00'); // Thursday in Tripoli: Friday and Saturday do not count
    $application = MerchantApplication::factory()->completed($this->bank)->create(['consents' => null]);

    $submitted = Onboarding::submit($application);

    expect($submitted->status)->toBeInstanceOf(Submitted::class)
        ->and($submitted->review_due_at->setTimezone('Africa/Tripoli')->toDateString())->toBe('2026-11-30')
        ->and($submitted->expires_at)->toBeNull()
        ->and($submitted->consents)->toHaveCount(3)
        ->and(sms()->lastMessageTo($application->owner_phone))->toContain($submitted->reference())
        ->and($this->operations->notifications()->count())->toBe(1)
        ->and(AuditEntry::query()->where('event', AuditEvent::MerchantApplicationSubmitted->value)->count())->toBe(1);
});

it('refuses to submit without every consent, while incomplete, or with a wrong code', function (): void {
    $application = MerchantApplication::factory()->completed($this->bank)->create();
    $applicant = Onboarding::applicant($application);
    $incomplete = MerchantApplication::factory()->create();

    expect(fn () => SubmitMerchantApplication::run($applicant, $application, [ApplicationConsent::Terms], '123456'))->toThrow(OnboardingRefused::class, 'consents_required')
        ->and(fn () => SubmitMerchantApplication::run(Onboarding::applicant($incomplete), $incomplete, ApplicationConsent::cases(), '123456'))->toThrow(OnboardingRefused::class, 'incomplete')
        ->and(fn () => SendApplicantCode::run(Onboarding::applicant($incomplete), $incomplete, OtpPurpose::MerchantApplicationSubmit))->toThrow(OnboardingRefused::class, 'wrong_step');

    SendApplicantCode::run($applicant, $application, OtpPurpose::MerchantApplicationSubmit);

    expect(fn () => SubmitMerchantApplication::run($applicant, $application, ApplicationConsent::cases(), '000000'))->toThrow(OtpInvalid::class)
        ->and($application->refresh()->status)->toBeInstanceOf(Draft::class);
});

it('asks for named missing items; the applicant provides them and submits again (GS1-04)', function (): void {
    $application = MerchantApplication::factory()->submitted($this->bank)->create();

    RequestApplicationMissingItems::run($this->operations, $application, [new MissingItem(ApplicationDocumentType::Lease, 'عقد ساري'), new MissingItem(ApplicationDocumentType::StorefrontPhoto)]);

    expect($application->refresh()->status)->toBeInstanceOf(MissingInfo::class)
        ->and($application->outstandingMissingItems())->toBe([ApplicationDocumentType::Lease, ApplicationDocumentType::StorefrontPhoto])
        ->and(sms()->lastMessageTo($application->owner_phone))->toContain('عقد الإيجار')
        ->and(fn () => Onboarding::submit($application))->toThrow(OnboardingRefused::class);

    UploadApplicationDocument::run(Onboarding::applicant($application), $application, ApplicationDocumentType::Lease, Onboarding::pdf());
    UploadApplicationDocument::run(Onboarding::applicant($application), $application, ApplicationDocumentType::StorefrontPhoto, Onboarding::image());

    $this->travel(1)->minutes();
    expect(Onboarding::submit($application->refresh())->status)->toBeInstanceOf(Submitted::class)
        ->and($application->refresh()->outstandingMissingItems())->toBe([]);
});

it('rejects with a reason the applicant reads; "other" needs a note; the applicant may re-apply with data kept (GS1-05)', function (): void {
    $application = MerchantApplication::factory()->submitted($this->bank)->create();

    expect(fn () => RejectMerchantApplication::run($this->operations, $application, ApplicationRejectionReason::Other))->toThrow(OnboardingRefused::class, 'note_required');

    RejectMerchantApplication::run($this->operations, $application, ApplicationRejectionReason::AccountInAnotherName);

    expect($application->refresh()->status)->toBeInstanceOf(Rejected::class)
        ->and($application->reviewedBy->is($this->operations))->toBeTrue()
        ->and(sms()->lastMessageTo($application->owner_phone))->toContain('حساب التحويل باسم شخص آخر');

    $draft = ResumeRejectedApplication::run(Onboarding::applicant($application), $application);

    expect($draft->status)->toBeInstanceOf(Draft::class)
        ->and($draft->rejection_reason)->toBeNull()
        ->and($draft->commercial_register)->not->toBeNull()
        ->and($draft->isReadyToSubmit())->toBeTrue();
});

it('approves: creates the store pending activation, its branches, the invited owner and the account under Tayser\'s check (GS1-02)', function (): void {
    $application = Onboarding::approved($this->bank, $this->operations);
    $merchant = $application->merchant;
    $owner = $merchant->users()->sole();

    expect($application->status)->toBeInstanceOf(Approved::class)
        ->and($application->rate_bps)->toBe(2000)
        ->and($merchant->status)->toBe(MerchantStatus::PendingActivation)
        ->and($merchant->rate_bps)->toBe(2000)
        ->and($merchant->legal_name)->toBe(Onboarding::LEGAL_NAME)
        ->and($merchant->cr_number)->toBe($application->cr_number)
        ->and($merchant->only(['trade_name_en', 'phone', 'tax_number', 'owner_name', 'activity', 'city']))->toBe([
            'trade_name_en' => 'Al Riyada Electronics', 'phone' => '+218213348812', 'tax_number' => '30012456789',
            'owner_name' => 'عبد الرحمن الريادي', 'activity' => 'إلكترونيات', 'city' => 'طرابلس',
        ])
        ->and($merchant->offers_delivery)->toBeTrue()
        ->and($merchant->branches()->pluck('status')->all())->toBe([BranchStatus::SettingUp, BranchStatus::SettingUp])
        ->and($owner->status)->toBe(UserStatus::Invited)
        ->and($owner->phone->formatE164())->toBe($application->owner_phone)
        ->and($owner->invitations()->sole()->role)->toBe(MerchantRole::Owner->roleName())
        ->and($merchant->accountChangeRequests()->sole()->status)->toBeInstanceOf(TayserReview::class)
        ->and($merchant->transferAccounts()->sole()->is_active)->toBeFalse()
        ->and(collect(sms()->sent())->where('to', $application->owner_phone)->count())->toBe(2);
});

it('activates the store when the owner accepts the agreement by code (MW-0.5)', function (): void {
    $application = Onboarding::approved($this->bank, $this->operations);
    $applicant = Onboarding::applicant($application);

    expect(fn () => AcceptMerchantAgreement::run($applicant, $application, '000000'))->toThrow(OtpExpired::class);

    $this->travel(1)->minutes();
    SendApplicantCode::run($applicant, $application, OtpPurpose::MerchantAgreement);
    $activated = AcceptMerchantAgreement::run($applicant, $application, lastSmsCode($application->owner_phone));

    expect($activated->status)->toBeInstanceOf(Activated::class)
        ->and($activated->merchant->status)->toBe(MerchantStatus::Active)
        ->and($activated->merchant->agreement_accepted_at)->not->toBeNull()
        ->and($activated->merchant->branches()->pluck('status')->unique()->all())->toBe([BranchStatus::Active])
        ->and(AuditEntry::query()->where('event', AuditEvent::MerchantAgreementAccepted->value)->count())->toBe(1);
});

it('refuses illegal steps: approving twice, reviewing a draft, accepting before approval', function (): void {
    $draft = MerchantApplication::factory()->completed($this->bank)->create();
    $approved = Onboarding::approved($this->bank, $this->operations);

    expect(fn () => ApproveMerchantApplication::run($this->operations, $approved, 2000))->toThrow(OnboardingRefused::class, 'wrong_step')
        ->and(fn () => ApproveMerchantApplication::run($this->operations, $draft, 2000))->toThrow(OnboardingRefused::class, 'wrong_step')
        ->and(fn () => RequestApplicationMissingItems::run($this->operations, $draft, [new MissingItem(ApplicationDocumentType::Lease)]))->toThrow(OnboardingRefused::class, 'wrong_step')
        ->and(fn () => AcceptMerchantAgreement::run(Onboarding::applicant($draft), $draft, '123456'))->toThrow(OnboardingRefused::class, 'wrong_step')
        ->and(fn () => ApproveMerchantApplication::run($this->operations, MerchantApplication::factory()->submitted()->create(), 0))->toThrow(InvalidArgumentException::class);
});

it('refuses approval when the register was taken meanwhile', function (): void {
    $application = MerchantApplication::factory()->submitted($this->bank)->create();
    Merchant::factory()->create(['cr_number' => $application->cr_number]);

    expect(fn () => ApproveMerchantApplication::run($this->operations, $application, 2000))->toThrow(OnboardingRefused::class, 'cr_already_registered')
        ->and(User::query()->where('phone', $application->owner_phone)->exists())->toBeFalse();
});

it('lets only Tayser operations and the general manager review; others are refused or get 404', function (): void {
    $application = MerchantApplication::factory()->submitted($this->bank)->create();

    expect(fn () => ApproveMerchantApplication::run(staffMember(TayserRole::Finance), $application, 2000))->toThrow(AuthorizationException::class)
        ->and(fn () => RejectMerchantApplication::run(staffMember(MerchantRole::Owner), $application, ApplicationRejectionReason::CrMismatch))
        ->toThrow(fn (AuthorizationException $denied) => expect($denied->status())->toBe(404))
        ->and(fn () => RequestApplicationMissingItems::run(staffMember(BankRole::Manager, $this->bank), $application, [new MissingItem(ApplicationDocumentType::Lease)]))
        ->toThrow(fn (AuthorizationException $denied) => expect($denied->status())->toBe(404))
        ->and(ApproveMerchantApplication::run(staffMember(TayserRole::GeneralManager), $application, 1800)->rate_bps)->toBe(1800);
});

it('refuses an empty missing-items request', function (): void {
    $application = MerchantApplication::factory()->submitted($this->bank)->create();

    expect(fn () => RequestApplicationMissingItems::run($this->operations, $application, []))->toThrow(OnboardingRefused::class, 'missing_items_required');
});
