<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Organizations\ApplicationConsent;
use App\Enums\Organizations\ApplicationDocumentType;
use App\Enums\Organizations\ApplicationRejectionReason;
use App\Enums\Organizations\ApplicationStep;
use App\Models\Bank;
use App\Models\MerchantApplication;
use App\States\Organizations\Draft;
use App\States\Organizations\MissingInfo;
use App\States\Organizations\Rejected;
use App\States\Organizations\Submitted;
use App\Support\Organizations\ReviewDeadline;
use App\Support\Transfers\Iban;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Http\UploadedFile;

/**
 * @extends Factory<MerchantApplication>
 */
class MerchantApplicationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'owner_phone' => '+21891'.fake()->unique()->numerify('#######'),
            'locale' => 'ar',
            'status' => Draft::class,
            'step' => ApplicationStep::CommercialRegister,
            'expires_at' => now()->addDays(MerchantApplication::DRAFT_LIFETIME_DAYS),
        ];
    }

    /**
     * Every step filled in and both required documents attached; ready to submit.
     */
    public function completed(?Bank $bank = null): static
    {
        $cr = 'TR-'.fake()->unique()->numerify('#####');

        return $this->state(fn (): array => [
            'owner_name' => 'عبد الرحمن الريادي',
            'step' => ApplicationStep::Review,
            'cr_number' => $cr,
            'commercial_register' => ['cr_number' => $cr, 'expires_on' => now()->addYear()->toDateString(), 'tax_number' => '30012456789', 'owner_name' => 'عبد الرحمن الريادي', 'legal_name' => 'شركة الريادة للإلكترونيات'],
            'business' => ['trade_name' => 'الريادة للإلكترونيات', 'trade_name_en' => 'Al Riyada Electronics', 'category' => 'إلكترونيات', 'city' => 'طرابلس', 'store_phone' => '+218213348812', 'description' => null],
            'passport' => ['full_name' => 'عبد الرحمن الريادي', 'passport_number' => 'LY1234567', 'nationality' => 'LBY', 'birth_date' => '1985-03-01', 'expires_on' => now()->addYears(3)->toDateString()],
            'branches' => [['name' => 'فرع قرجي', 'address' => 'شارع قرجي', 'city' => 'طرابلس'], ['name' => 'فرع الظهرة', 'address' => 'شارع الظهرة', 'city' => 'طرابلس']],
            'transfer_bank_id' => $bank ?? Bank::factory(),
            'transfer_iban' => Iban::fromBasicAccount('002'.fake()->numerify('##################')),
            'transfer_holder_name' => 'شركة الريادة للإلكترونيات',
            'sales_settings' => ['acceptance_mode' => 'manual', 'response_hours' => 24, 'plan_months' => [3, 6, 12], 'offers_pickup' => true, 'offers_delivery' => true],
            'consents' => array_map(fn (ApplicationConsent $consent): string => $consent->value, ApplicationConsent::cases()),
        ])->afterCreating(function (MerchantApplication $application): void {
            foreach ([ApplicationDocumentType::CommercialRegister, ApplicationDocumentType::OwnerPassport] as $type) {
                $application->addMedia(UploadedFile::fake()->createWithContent("{$type->value}.pdf", "%PDF-1.4\n%demo\n"))->toMediaCollection($type->collection());
            }
        });
    }

    public function submitted(?Bank $bank = null): static
    {
        return $this->completed($bank)->state(fn (): array => [
            'status' => Submitted::class,
            'expires_at' => null,
            'submitted_at' => now(),
            'review_due_at' => ReviewDeadline::after(now()),
        ]);
    }

    public function missingInfo(ApplicationDocumentType $document = ApplicationDocumentType::Lease): static
    {
        return $this->submitted()->state(fn (): array => [
            'status' => MissingInfo::class,
            'missing_items' => [['document' => $document->value, 'note' => 'عقد إيجار ساري', 'provided_at' => null]],
            'reviewed_at' => now(),
        ]);
    }

    public function rejected(): static
    {
        return $this->submitted()->state(fn (): array => [
            'status' => Rejected::class,
            'rejection_reason' => ApplicationRejectionReason::ActivityNotAllowed,
            'rejection_note' => null,
            'reviewed_at' => now(),
        ]);
    }
}
