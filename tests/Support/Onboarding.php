<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Actions\Organizations\ApproveMerchantApplication;
use App\Actions\Organizations\SendApplicantCode;
use App\Actions\Organizations\SubmitMerchantApplication;
use App\Contracts\Organizations\DocumentReader;
use App\Data\Organizations\CommercialRegisterReading;
use App\Data\Organizations\PassportReading;
use App\Data\Organizations\VerifiedApplicant;
use App\Enums\Identity\OtpPurpose;
use App\Enums\Identity\TayserRole;
use App\Enums\Organizations\ApplicationConsent;
use App\Models\Bank;
use App\Models\MerchantApplication;
use App\Models\User;
use App\Support\Transfers\Iban;
use Illuminate\Http\UploadedFile;
use Propaganistas\LaravelPhone\PhoneNumber;

/**
 * Onboarding scenarios as they happen: an applicant with a verified phone, an application at each
 * step, and Tayser operations reviewing it.
 */
final class Onboarding
{
    public const string LEGAL_NAME = 'شركة الريادة للإلكترونيات';

    public static function applicant(MerchantApplication $application): VerifiedApplicant
    {
        return new VerifiedApplicant(new PhoneNumber($application->owner_phone));
    }

    public static function iban(string $seed = '1'): string
    {
        return Iban::fromBasicAccount('002'.str_pad($seed, 18, '0', STR_PAD_LEFT));
    }

    public static function pdf(string $name = 'document.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj << >> endobj\n%%EOF\n");
    }

    public static function image(string $name = 'scan.jpg'): UploadedFile
    {
        return UploadedFile::fake()->image($name, 800, 600);
    }

    /**
     * A reader that proposes the given values, standing in for the OCR provider.
     */
    public static function fakeReader(?CommercialRegisterReading $register = null, ?PassportReading $passport = null): void
    {
        app()->instance(DocumentReader::class, new readonly class($register ?? new CommercialRegisterReading, $passport ?? new PassportReading) implements DocumentReader
        {
            public function __construct(private CommercialRegisterReading $register, private PassportReading $passport) {}

            public function readCommercialRegister(UploadedFile $image): CommercialRegisterReading
            {
                return $this->register;
            }

            public function readPassport(UploadedFile $image): PassportReading
            {
                return $this->passport;
            }
        });
    }

    public static function submit(MerchantApplication $application): MerchantApplication
    {
        $applicant = self::applicant($application);
        SendApplicantCode::run($applicant, $application, OtpPurpose::MerchantApplicationSubmit);

        return SubmitMerchantApplication::run($applicant, $application, ApplicationConsent::cases(), lastSmsCode($application->owner_phone));
    }

    public static function operations(): User
    {
        return staffMember(TayserRole::Operations);
    }

    /**
     * A submitted application approved by operations at 20%.
     */
    public static function approved(?Bank $bank = null, ?User $reviewer = null): MerchantApplication
    {
        $application = MerchantApplication::factory()->submitted($bank ?? Bank::factory()->create())->create();

        return ApproveMerchantApplication::run($reviewer ?? self::operations(), $application, 2000);
    }
}
