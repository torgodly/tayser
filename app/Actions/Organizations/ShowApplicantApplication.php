<?php

declare(strict_types=1);

namespace App\Actions\Organizations;

use App\Data\Organizations\VerifiedApplicant;
use App\Enums\Organizations\ApplicationDocumentType;
use App\Enums\Organizations\ApplicationStep;
use App\Models\MerchantApplication;
use App\Support\Phone\LibyanPhone;
use App\Support\Transfers\Iban;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;
use Propaganistas\LaravelPhone\PhoneNumber;

/**
 * What the applicant sees of their own application (MW-0.4 steps, MW-0.6 status, MW-0.5 agreement):
 * every step's data as they entered it, the documents (type and format only), the transfer account
 * masked, the missing items and the decision. Explicit fields only; never internal ids, never the
 * full IBAN.
 */
class ShowApplicantApplication
{
    use AsAction;

    /**
     * Documents offered in step 5, in the drawn order (4106:18882). The lease, the shop-front photo and «مستند آخر» are
     * only uploaded when Tayser asks for them (missing items, MW-0.6).
     */
    public const array STEP_DOCUMENTS = [
        ApplicationDocumentType::CommercialRegister, ApplicationDocumentType::TradeLicense,
        ApplicationDocumentType::TaxCertificate, ApplicationDocumentType::OwnerPassport,
    ];

    /**
     * @return array<string, mixed>
     */
    public function handle(VerifiedApplicant $applicant, MerchantApplication $application): array
    {
        Gate::forUser(null)->authorize('edit', [$application, $applicant]);
        $application->loadMissing(['media', 'transferBank', 'merchant']);

        return [
            'public_id' => $application->public_id,
            'reference' => $application->reference(),
            'status' => $application->status->getValue(),
            'editable' => $application->status->isEditable(),
            'resume_step' => $application->resumeStep()->value,
            'completed_steps' => count(array_filter(ApplicationStep::cases(), fn (ApplicationStep $step): bool => $step !== ApplicationStep::Review && $application->isStepComplete($step))),
            'ready_to_submit' => $application->isReadyToSubmit(),
            'owner_phone' => LibyanPhone::display(new PhoneNumber($application->owner_phone, LibyanPhone::COUNTRY)),
            'owner_phone_masked' => LibyanPhone::maskCodeTarget(new PhoneNumber($application->owner_phone, LibyanPhone::COUNTRY)),
            'commercial_register' => $application->commercial_register,
            'business' => $this->business($application),
            'passport' => $application->passport,
            // Step 3 «الاسم الكامل» starts from the owner's name given in step 1 until a passport is saved.
            'passport_prefill' => $application->passport === null && $application->owner_name !== null ? ['full_name' => $application->owner_name] : null,
            'branches' => $application->branches ?? [],
            'documents' => $this->documents($application),
            'transfer_account' => $this->transferAccount($application),
            'sales_settings' => $application->sales_settings,
            'missing_items' => $this->missingItems($application),
            'rejection' => $application->rejection_reason === null ? null : [
                'reason' => $application->rejection_reason->label(), 'note' => $application->rejection_note,
            ],
            'rate_bps' => $application->rate_bps,
            'saved_at' => $application->updated_at->toIso8601String(),
            'submitted_at' => $application->submitted_at?->toIso8601String(),
            'review_due_at' => $application->review_due_at?->toIso8601String(),
            'expires_at' => $application->expires_at?->toIso8601String(),
        ];
    }

    /**
     * @return list<array{type: string, label: string, required: bool, uploaded: bool, format: string|null, from_step: int|null}>
     */
    private function documents(MerchantApplication $application): array
    {
        return array_map(function (ApplicationDocumentType $type) use ($application): array {
            $media = $application->getFirstMedia($type->collection());

            return [
                'type' => $type->value,
                'label' => $type->label(),
                'required' => $type->isRequired(),
                'uploaded' => $media !== null,
                'format' => $media === null ? null : ($media->mime_type === 'application/pdf' ? 'pdf' : 'image'),
                'from_step' => $this->fromStep($media?->getCustomProperty('from_step')),
            ];
        }, self::STEP_DOCUMENTS);
    }

    /**
     * Step 2 as entered, with the store phone in its national form as typed on screens (`021 334 8812`).
     *
     * @return array<string, string|null>|null
     */
    private function business(MerchantApplication $application): ?array
    {
        $business = $application->business;
        $phone = $business['store_phone'] ?? null;

        if ($business === null || $phone === null || ! str_starts_with($phone, '+')) {
            return $business;
        }

        return [...$business, 'store_phone' => LibyanPhone::display(new PhoneNumber($phone, LibyanPhone::COUNTRY))];
    }

    private function fromStep(mixed $step): ?int
    {
        return is_int($step) ? $step : null;
    }

    /**
     * @return array{bank: array{public_id: string, name: string}|null, iban_masked: string, holder_name: string|null}|null
     */
    private function transferAccount(MerchantApplication $application): ?array
    {
        if ($application->transfer_iban === null) {
            return null;
        }

        return [
            'bank' => $application->transferBank === null ? null : [
                'public_id' => $application->transferBank->public_id, 'name' => $application->transferBank->displayName(),
            ],
            'iban_masked' => Iban::mask(Iban::lastFour($application->transfer_iban)),
            'holder_name' => $application->transfer_holder_name,
        ];
    }

    /**
     * @return list<array{document: string, label: string, note: string|null, provided: bool}>
     */
    private function missingItems(MerchantApplication $application): array
    {
        return array_map(fn (array $item): array => [
            'document' => $item['document'],
            'label' => ApplicationDocumentType::from($item['document'])->label(),
            'note' => $item['note'],
            'provided' => $item['provided_at'] !== null,
        ], $application->missing_items ?? []);
    }
}
