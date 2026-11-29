<?php

declare(strict_types=1);

namespace App\Models;

use App\Data\Organizations\BranchDraft;
use App\Data\Organizations\SalesSettings;
use App\Enums\Organizations\ApplicationConsent;
use App\Enums\Organizations\ApplicationDocumentType;
use App\Enums\Organizations\ApplicationRejectionReason;
use App\Enums\Organizations\ApplicationStep;
use App\Models\Concerns\HasPublicId;
use App\States\Organizations\Activated;
use App\States\Organizations\MerchantApplicationStatus;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\MerchantApplicationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\ModelStates\HasStates;

/**
 * A store's onboarding application (MW-0.4, A-3.1), owned by the phone that verified it. Each step's
 * data is kept as entered; the owner's passport and the IBAN are encrypted. Documents are stored
 * privately in medialibrary, one collection per document type. `missing_items` lists what Tayser
 * asked for and when each was provided.
 *
 * @property int $id
 * @property string $public_id
 * @property string $owner_phone
 * @property string|null $owner_name
 * @property string $locale
 * @property MerchantApplicationStatus $status
 * @property ApplicationStep $step
 * @property string|null $cr_number
 * @property array<string, string|null>|null $commercial_register
 * @property array<string, string|null>|null $business
 * @property array<string, string>|null $passport
 * @property list<array{name: string, address: string, city: string}>|null $branches
 * @property int|null $transfer_bank_id
 * @property string|null $transfer_iban
 * @property string|null $transfer_holder_name
 * @property array<string, mixed>|null $sales_settings
 * @property list<string>|null $consents
 * @property list<array{document: string, note: string|null, provided_at: string|null}>|null $missing_items
 * @property ApplicationRejectionReason|null $rejection_reason
 * @property string|null $rejection_note
 * @property int|null $rate_bps
 * @property int|null $reviewed_by_id
 * @property int|null $merchant_id
 * @property CarbonInterface|null $expires_at
 * @property Carbon|null $submitted_at
 * @property Carbon|null $review_due_at
 * @property Carbon|null $reviewed_at
 * @property Carbon|null $activated_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Fillable(['owner_phone', 'locale'])]
#[Hidden(['id', 'passport', 'transfer_iban', 'transfer_bank_id', 'reviewed_by_id', 'merchant_id'])]
#[RouteKey('public_id')]
class MerchantApplication extends Model implements HasMedia
{
    /** @use HasFactory<MerchantApplicationFactory> */
    use HasFactory, HasPublicId, HasStates, InteractsWithMedia;

    public const int DRAFT_LIFETIME_DAYS = 30;

    /** @var list<string> */
    public const array DOCUMENT_MIME_TYPES = ['application/pdf', 'image/jpeg', 'image/png'];

    public const int DOCUMENT_MAX_KILOBYTES = 10_240;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'owner_name' => null, 'locale' => 'ar', 'step' => 1, 'cr_number' => null, 'commercial_register' => null,
        'business' => null, 'passport' => null, 'branches' => null, 'transfer_bank_id' => null, 'transfer_iban' => null,
        'transfer_holder_name' => null, 'sales_settings' => null, 'consents' => null, 'missing_items' => null,
        'rejection_reason' => null, 'rejection_note' => null, 'rate_bps' => null, 'reviewed_by_id' => null,
        'merchant_id' => null, 'expires_at' => null, 'submitted_at' => null, 'review_due_at' => null,
        'reviewed_at' => null, 'activated_at' => null,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => MerchantApplicationStatus::class,
            'step' => ApplicationStep::class,
            'commercial_register' => 'array',
            'business' => 'array',
            'passport' => 'encrypted:array',
            'branches' => 'array',
            'transfer_iban' => 'encrypted',
            'sales_settings' => 'array',
            'consents' => 'array',
            'missing_items' => 'array',
            'rejection_reason' => ApplicationRejectionReason::class,
            'rate_bps' => 'integer',
            'expires_at' => 'datetime',
            'submitted_at' => 'datetime',
            'review_due_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'activated_at' => 'datetime',
        ];
    }

    public function registerMediaCollections(): void
    {
        foreach (ApplicationDocumentType::cases() as $type) {
            $this->addMediaCollection($type->collection())->useDisk('local')->singleFile()->acceptsMimeTypes(self::DOCUMENT_MIME_TYPES);
        }
    }

    /**
     * @return BelongsTo<Bank, $this>
     */
    public function transferBank(): BelongsTo
    {
        return $this->belongsTo(Bank::class, 'transfer_bank_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by_id');
    }

    /**
     * The store created when the application was approved.
     *
     * @return BelongsTo<Merchant, $this>
     */
    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    /**
     * Applications that are not history yet (one per phone).
     *
     * @param  Builder<self>  $query
     */
    public function scopeInProgress(Builder $query): void
    {
        $query->whereNot('status', Activated::$name);
    }

    /**
     * The number the applicant quotes («رقم الطلب MA-2026-0318», MW-0.6): the year it was opened and the id.
     */
    public function reference(): string
    {
        return sprintf('MA-%s-%04d', $this->created_at->format('Y'), $this->id);
    }

    public function hasDocument(ApplicationDocumentType $type): bool
    {
        return $this->getMedia($type->collection())->isNotEmpty();
    }

    public function isStepComplete(ApplicationStep $step): bool
    {
        return match ($step) {
            ApplicationStep::CommercialRegister => $this->commercial_register !== null,
            ApplicationStep::Business => $this->business !== null,
            ApplicationStep::OwnerPassport => $this->hasValidPassport(),
            ApplicationStep::Branches => ($this->branches ?? []) !== [],
            ApplicationStep::Documents => $this->hasDocument(ApplicationDocumentType::CommercialRegister) && $this->hasDocument(ApplicationDocumentType::OwnerPassport),
            ApplicationStep::TransferAccount => $this->transfer_iban !== null,
            ApplicationStep::SalesSettings => $this->sales_settings !== null,
            ApplicationStep::Review => $this->submitted_at !== null,
        };
    }

    /**
     * A passport is on file and valid today in Tripoli (an expired one is kept only as a draft).
     */
    public function hasValidPassport(): bool
    {
        $expiresOn = $this->passport['expires_on'] ?? null;

        return $expiresOn !== null && CarbonImmutable::parse($expiresOn, 'Africa/Tripoli')->isAfter(now('Africa/Tripoli')->startOfDay());
    }

    /**
     * Where the applicant picks up again: the first step not yet completed (GS1-04).
     */
    public function resumeStep(): ApplicationStep
    {
        foreach (ApplicationStep::cases() as $step) {
            if ($step !== ApplicationStep::Review && ! $this->isStepComplete($step)) {
                return $step;
            }
        }

        return ApplicationStep::Review;
    }

    public function isReadyToSubmit(): bool
    {
        return $this->resumeStep() === ApplicationStep::Review && $this->outstandingMissingItems() === [];
    }

    /**
     * Requested items the applicant has not provided yet.
     *
     * @return list<ApplicationDocumentType>
     */
    public function outstandingMissingItems(): array
    {
        return array_values(array_map(
            fn (array $item): ApplicationDocumentType => ApplicationDocumentType::from($item['document']),
            array_filter($this->missing_items ?? [], fn (array $item): bool => $item['provided_at'] === null),
        ));
    }

    /**
     * @return list<ApplicationConsent>
     */
    public function givenConsents(): array
    {
        return array_map(fn (string $consent): ApplicationConsent => ApplicationConsent::from($consent), $this->consents ?? []);
    }

    /**
     * @return list<BranchDraft>
     */
    public function branchDrafts(): array
    {
        return array_map(fn (array $branch): BranchDraft => BranchDraft::fromArray($branch), $this->branches ?? []);
    }

    public function salesSettings(): ?SalesSettings
    {
        return $this->sales_settings === null ? null : SalesSettings::fromArray($this->sales_settings);
    }

    public function legalName(): ?string
    {
        return $this->commercial_register['legal_name'] ?? null;
    }
}
