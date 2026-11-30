<?php

declare(strict_types=1);

use App\Actions\Organizations\ReadCommercialRegister;
use App\Actions\Organizations\ReadOwnerPassport;
use App\Actions\Organizations\SaveApplicationBranches;
use App\Actions\Organizations\SaveApplicationTransferAccount;
use App\Actions\Organizations\SaveBusinessDetails;
use App\Actions\Organizations\SaveCommercialRegister;
use App\Actions\Organizations\SaveOwnerPassport;
use App\Actions\Organizations\SaveSalesSettings;
use App\Actions\Organizations\StartMerchantApplication;
use App\Actions\Organizations\UploadApplicationDocument;
use App\Actions\Organizations\VerifyApplicantPhone;
use App\Contracts\Organizations\DocumentReader;
use App\Data\Organizations\BranchDraft;
use App\Data\Organizations\BusinessDetails;
use App\Data\Organizations\CommercialRegisterDetails;
use App\Data\Organizations\CommercialRegisterReading;
use App\Data\Organizations\OwnerPassportDetails;
use App\Data\Organizations\PassportReading;
use App\Data\Organizations\SalesSettings;
use App\Data\Organizations\VerifiedApplicant;
use App\Data\Transfers\TransferAccountDetails;
use App\Enums\Identity\MerchantRole;
use App\Enums\Organizations\ApplicationDocumentType;
use App\Enums\Organizations\ApplicationStep;
use App\Enums\Organizations\BranchAcceptanceMode;
use App\Enums\Organizations\OnboardingRefusalReason;
use App\Enums\Plans\PlanDuration;
use App\Exceptions\Identity\OtpInvalid;
use App\Exceptions\Organizations\OnboardingRefused;
use App\Exceptions\Transfers\TransferRefused;
use App\Models\Bank;
use App\Models\Merchant;
use App\Models\MerchantApplication;
use App\States\Organizations\Draft;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Propaganistas\LaravelPhone\PhoneNumber;
use Tests\Support\Onboarding;

beforeEach(function (): void {
    $this->phone = new PhoneNumber('+218913334455');
});

function verifiedDraft(PhoneNumber $phone): MerchantApplication
{
    StartMerchantApplication::run($phone, 'ar');

    return VerifyApplicantPhone::run($phone, lastSmsCode($phone->formatE164()), 'ar');
}

function register(string $number = 'TR-60127'): CommercialRegisterDetails
{
    return new CommercialRegisterDetails($number, now()->addYear()->toDateString(), '300 1245 6789', 'عبد الرحمن الريادي', Onboarding::LEGAL_NAME);
}

function business(): BusinessDetails
{
    return new BusinessDetails('الريادة للإلكترونيات', 'Al Riyada Electronics', 'إلكترونيات', 'طرابلس', '021 334 8812');
}

it('keeps the four Figma fields of steps 1 and 2: tax number (optional), owner name, English name, store phone (D8)', function (): void {
    $application = verifiedDraft($this->phone);
    $applicant = Onboarding::applicant($application);

    SaveCommercialRegister::run($applicant, $application, register());
    $saved = SaveBusinessDetails::run($applicant, $application, business());

    expect($saved->commercial_register)->toBe([
        'cr_number' => 'TR-60127', 'expires_on' => now()->addYear()->toDateString(), 'tax_number' => '30012456789',
        'owner_name' => 'عبد الرحمن الريادي', 'legal_name' => Onboarding::LEGAL_NAME,
    ])
        ->and($saved->owner_name)->toBe('عبد الرحمن الريادي')
        ->and($saved->business)->toBe([
            'trade_name' => 'الريادة للإلكترونيات', 'trade_name_en' => 'Al Riyada Electronics', 'category' => 'إلكترونيات',
            'city' => 'طرابلس', 'store_phone' => '+218213348812', 'description' => null,
        ]);

    $withoutTax = SaveCommercialRegister::run($applicant, $application, new CommercialRegisterDetails('TR-60127', now()->addYear()->toDateString(), '  ', 'عبد الرحمن الريادي', Onboarding::LEGAL_NAME));
    expect($withoutTax->commercial_register['tax_number'])->toBeNull();
});

it('verifies the owner\'s phone by code and opens a draft kept 30 days (MW-0.4 0.1-0.2)', function (): void {
    $this->freezeSecond(); // the expiry date is compared with today's, which changes at midnight
    $application = verifiedDraft($this->phone);

    expect($application->status)->toBeInstanceOf(Draft::class)
        ->and($application->owner_phone)->toBe('+218913334455')
        ->and($application->resumeStep())->toBe(ApplicationStep::CommercialRegister)
        ->and($application->expires_at->toDateString())->toBe(now()->addDays(30)->toDateString());
});

it('refuses a wrong code and a number already linked to a staff account', function (): void {
    StartMerchantApplication::run($this->phone, 'ar');

    expect(fn () => VerifyApplicantPhone::run($this->phone, '000000', 'ar'))->toThrow(OtpInvalid::class);

    $staff = staffMember(MerchantRole::Seller);
    expect(fn () => StartMerchantApplication::run($staff->phone, 'ar'))
        ->toThrow(fn (OnboardingRefused $refused) => expect($refused->reason->value)->toBe('phone_registered'));
});

it('resumes the same application from any device, from the step where the applicant stopped (GS1-04)', function (): void {
    $first = verifiedDraft($this->phone);
    SaveCommercialRegister::run(Onboarding::applicant($first), $first, register());
    $this->travel(1)->minutes();

    $again = verifiedDraft($this->phone);

    expect($again->is($first))->toBeTrue()
        ->and($again->resumeStep())->toBe(ApplicationStep::Business)
        ->and(MerchantApplication::query()->count())->toBe(1);
});

it('proposes the register\'s fields read from the photo and keeps the photo as the register document', function (): void {
    $application = verifiedDraft($this->phone);
    Onboarding::fakeReader(new CommercialRegisterReading('TR-60127', Onboarding::LEGAL_NAME), new PassportReading('عبد الرحمن الريادي', 'LY1234567'));

    $register = ReadCommercialRegister::run(Onboarding::applicant($application), $application, Onboarding::image());
    $passport = ReadOwnerPassport::run(Onboarding::applicant($application), $application, Onboarding::image());

    expect($register->crNumber)->toBe('TR-60127')
        ->and($passport->passportNumber)->toBe('LY1234567')
        ->and($application->refresh()->hasDocument(ApplicationDocumentType::CommercialRegister))->toBeTrue()
        ->and($application->hasDocument(ApplicationDocumentType::OwnerPassport))->toBeTrue()
        ->and($application->commercial_register)->toBeNull();
});

it('reads nothing with the manual-entry reader, so the applicant types the fields', function (): void {
    $application = verifiedDraft($this->phone);

    $reading = ReadCommercialRegister::run(Onboarding::applicant($application), $application, Onboarding::image());

    expect($reading->crNumber)->toBeNull()->and($reading->legalName)->toBeNull();
});

it('saves every step with its own validation and reaches the review step', function (): void {
    $application = verifiedDraft($this->phone);
    $applicant = Onboarding::applicant($application);
    $bank = Bank::factory()->create();

    SaveCommercialRegister::run($applicant, $application, register());
    SaveBusinessDetails::run($applicant, $application, business());
    SaveOwnerPassport::run($applicant, $application, new OwnerPassportDetails('عبد الرحمن الريادي', 'ly1234567', 'lby', '1985-03-01', now()->addYears(3)->toDateString()));
    SaveApplicationBranches::run($applicant, $application, [new BranchDraft('فرع قرجي', 'شارع قرجي', 'طرابلس')]);
    UploadApplicationDocument::run($applicant, $application, ApplicationDocumentType::CommercialRegister, Onboarding::pdf());
    UploadApplicationDocument::run($applicant, $application, ApplicationDocumentType::OwnerPassport, Onboarding::image());
    SaveApplicationTransferAccount::run($applicant, $application, new TransferAccountDetails($bank, Onboarding::iban(), 'شركة الريادة للالكترونيات'));
    $saved = SaveSalesSettings::run($applicant, $application, new SalesSettings(BranchAcceptanceMode::Manual, 24, [PlanDuration::SixMonths, PlanDuration::ThreeMonths], true, false));

    expect($saved->resumeStep())->toBe(ApplicationStep::Review)
        ->and($saved->step)->toBe(ApplicationStep::Review)
        ->and($saved->isReadyToSubmit())->toBeTrue()
        ->and($saved->passport['passport_number'])->toBe('LY1234567')
        ->and($saved->owner_name)->toBe('عبد الرحمن الريادي')
        ->and($saved->sales_settings['plan_months'])->toBe([3, 6])
        ->and($saved->transfer_iban)->toBe(Onboarding::iban())
        ->and($saved->getRawOriginal('transfer_iban'))->not->toContain(Onboarding::iban())
        ->and($saved->getRawOriginal('passport'))->not->toContain('LY1234567');
});

it('rejects invalid step data per field', function (): void {
    $application = verifiedDraft($this->phone);
    $applicant = Onboarding::applicant($application);

    expect(fn () => SaveCommercialRegister::run($applicant, $application, new CommercialRegisterDetails('', 'yesterday', '12-34', '', 'x')))
        ->toThrow(fn (ValidationException $e) => expect(array_keys($e->errors()))->toContain('cr_number', 'expires_on', 'tax_number', 'owner_name', 'legal_name'))
        ->and(fn () => SaveBusinessDetails::run($applicant, $application, new BusinessDetails('الريادة', 'الريادة', 'إلكترونيات', 'طرابلس', '12345')))
        ->toThrow(fn (ValidationException $e) => expect(array_keys($e->errors()))->toBe(['trade_name_en', 'store_phone']))
        ->and(fn () => SaveApplicationBranches::run($applicant, $application, []))->toThrow(ValidationException::class)
        ->and(fn () => SaveApplicationBranches::run($applicant, $application, [new BranchDraft('فرع', 'أ', 'طرابلس'), new BranchDraft('فرع', 'ب', 'طرابلس')]))->toThrow(ValidationException::class)
        ->and(fn () => SaveSalesSettings::run($applicant, $application, new SalesSettings(BranchAcceptanceMode::Auto, 24, [], false, false)))->toThrow(ValidationException::class)
        ->and(fn () => UploadApplicationDocument::run($applicant, $application, ApplicationDocumentType::Lease, UploadedFile::fake()->create('x.exe', 10, 'application/x-msdownload')))->toThrow(OnboardingRefused::class)
        ->and(fn () => UploadApplicationDocument::run($applicant, $application, ApplicationDocumentType::Lease, UploadedFile::fake()->create('big.pdf', 11_000, 'application/pdf')))->toThrow(OnboardingRefused::class);
});

it('blocks an expired passport until a valid one is given', function (): void {
    $application = verifiedDraft($this->phone);

    expect(fn () => SaveOwnerPassport::run(Onboarding::applicant($application), $application, new OwnerPassportDetails('عبد الرحمن الريادي', 'LY1234567', 'LBY', '1985-03-01', now()->subDay()->toDateString())))
        ->toThrow(fn (OnboardingRefused $refused) => expect($refused->reason->value)->toBe('passport_expired'));
});

it('blocks a register already linked to a store or to an application under review (no duplicates)', function (): void {
    Merchant::factory()->create(['cr_number' => 'TR-11111']);
    MerchantApplication::factory()->submitted()->create(['cr_number' => 'TR-22222']);
    $application = verifiedDraft($this->phone);
    $applicant = Onboarding::applicant($application);

    expect(fn () => SaveCommercialRegister::run($applicant, $application, register('TR-11111')))->toThrow(OnboardingRefused::class, 'cr_already_registered')
        ->and(fn () => SaveCommercialRegister::run($applicant, $application, register('TR-22222')))->toThrow(OnboardingRefused::class, 'cr_already_registered');
});

it('refuses an account whose holder is not the registered name, an invalid IBAN and a non-partner bank (GS1-05)', function (): void {
    $application = verifiedDraft($this->phone);
    $applicant = Onboarding::applicant($application);
    $bank = Bank::factory()->create();

    expect(fn () => SaveApplicationTransferAccount::run($applicant, $application, new TransferAccountDetails($bank, Onboarding::iban(), Onboarding::LEGAL_NAME)))->toThrow(OnboardingRefused::class, 'incomplete');

    SaveCommercialRegister::run($applicant, $application, register());

    expect(fn () => SaveApplicationTransferAccount::run($applicant, $application, new TransferAccountDetails($bank, Onboarding::iban(), 'محمد علي')))->toThrow(OnboardingRefused::class, 'holder_mismatch')
        ->and(fn () => new TransferAccountDetails($bank, 'LY00123', Onboarding::LEGAL_NAME))->toThrow(TransferRefused::class, 'invalid_iban')
        ->and(fn () => new TransferAccountDetails(Bank::factory()->suspended()->create(), Onboarding::iban(), Onboarding::LEGAL_NAME))->toThrow(TransferRefused::class, 'bank_not_partner');
});

it('lets only the verified phone touch the application, and never a staff session', function (): void {
    $application = verifiedDraft($this->phone);
    $stranger = new VerifiedApplicant(new PhoneNumber('+218919998877'));

    expect(fn () => SaveCommercialRegister::run($stranger, $application, register()))
        ->toThrow(fn (AuthorizationException $denied) => expect($denied->status())->toBe(404));
});

it('refuses edits once the application is submitted', function (): void {
    $application = MerchantApplication::factory()->submitted()->create();

    expect(fn () => SaveBusinessDetails::run(Onboarding::applicant($application), $application, business()))
        ->toThrow(OnboardingRefused::class, 'wrong_step');
});

it('refuses an unreadable photo and keeps nothing, so the applicant retakes it', function (): void {
    $application = verifiedDraft($this->phone);
    app()->instance(DocumentReader::class, new class implements DocumentReader
    {
        public function readCommercialRegister(UploadedFile $image): CommercialRegisterReading
        {
            throw new OnboardingRefused(OnboardingRefusalReason::DocumentUnreadable);
        }

        public function readPassport(UploadedFile $image): PassportReading
        {
            throw new OnboardingRefused(OnboardingRefusalReason::DocumentUnreadable);
        }
    });

    expect(fn () => ReadCommercialRegister::run(Onboarding::applicant($application), $application, Onboarding::image()))->toThrow(OnboardingRefused::class, 'document_unreadable')
        ->and($application->refresh()->hasDocument(ApplicationDocumentType::CommercialRegister))->toBeFalse();
});
