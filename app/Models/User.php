<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Identity\Portal;
use App\Enums\Identity\UserStatus;
use App\Enums\Organizations\OrganizationType;
use App\Models\Concerns\HasActivationWork;
use App\Models\Concerns\HasOrganizationRoles;
use App\Models\Concerns\HasPublicId;
use Carbon\CarbonInterface;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Propaganistas\LaravelPhone\Casts\E164PhoneNumberCast;
use Propaganistas\LaravelPhone\PhoneNumber;

/**
 * A staff member of exactly one organization: a merchant, a bank or Tayser (ADR 0001 §2).
 *
 * @property int $id
 * @property string $public_id
 * @property string $name
 * @property PhoneNumber $phone
 * @property string|null $email
 * @property string|null $locale
 * @property string|null $password
 * @property string $organization_type
 * @property int $organization_id
 * @property int|null $branch_id
 * @property UserStatus $status
 * @property int $failed_sign_in_attempts
 * @property Carbon|null $locked_until
 * @property Carbon|null $last_login_at
 * @property Carbon|null $home_tour_seen_at
 * @property Carbon|null $suspended_at
 * @property int|null $suspended_by_id
 * @property string|null $suspension_reason
 * @property Carbon|null $import_notice_dismissed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Merchant|Bank|TayserOrganization $organization
 */
#[Fillable(['name', 'phone', 'email', 'locale'])]
#[Hidden(['id', 'password', 'remember_token', 'organization_id', 'branch_id', 'suspended_by_id'])]
#[RouteKey('public_id')]
class User extends Authenticatable implements HasLocalePreference
{
    /** @use HasFactory<UserFactory> */
    use HasActivationWork, HasFactory, HasOrganizationRoles, HasPublicId, Notifiable;

    /**
     * Column defaults, so a model fresh from create() has every attribute strict mode may read.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'email' => null,
        'locale' => null,
        'branch_id' => null,
        'status' => 'active',
        'failed_sign_in_attempts' => 0,
        'locked_until' => null,
        'last_login_at' => null,
        'home_tour_seen_at' => null,
        'suspended_at' => null,
        'suspended_by_id' => null,
        'suspension_reason' => null,
        'import_notice_dismissed_at' => null,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'phone' => E164PhoneNumberCast::class.':LY',
            'password' => 'hashed',
            'status' => UserStatus::class,
            'failed_sign_in_attempts' => 'integer',
            'locked_until' => 'datetime',
            'last_login_at' => 'datetime',
            'home_tour_seen_at' => 'datetime',
            'suspended_at' => 'datetime',
            'import_notice_dismissed_at' => 'datetime',
        ];
    }

    /**
     * @return MorphTo<Merchant|Bank|TayserOrganization, $this>
     */
    public function organization(): MorphTo
    {
        /** @var MorphTo<Merchant|Bank|TayserOrganization, $this> */
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function suspendedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'suspended_by_id');
    }

    /**
     * @return HasMany<User, $this>
     */
    public function suspendedUsers(): HasMany
    {
        return $this->hasMany(User::class, 'suspended_by_id');
    }

    /**
     * @return HasMany<TrustedDevice, $this>
     */
    public function trustedDevices(): HasMany
    {
        return $this->hasMany(TrustedDevice::class);
    }

    /**
     * The invitations that brought this user in.
     *
     * @return HasMany<Invitation, $this>
     */
    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class);
    }

    /**
     * @return HasMany<Invitation, $this>
     */
    public function sentInvitations(): HasMany
    {
        return $this->hasMany(Invitation::class, 'invited_by_id');
    }

    /**
     * @return HasMany<ApprovalRequest, $this>
     */
    public function requestedApprovals(): HasMany
    {
        return $this->hasMany(ApprovalRequest::class, 'requested_by_id');
    }

    /**
     * @return HasMany<ApprovalRequest, $this>
     */
    public function decidedApprovals(): HasMany
    {
        return $this->hasMany(ApprovalRequest::class, 'decided_by_id');
    }

    /**
     * @return HasMany<SensitiveReveal, $this>
     */
    public function sensitiveReveals(): HasMany
    {
        return $this->hasMany(SensitiveReveal::class);
    }

    public function portal(): Portal
    {
        return OrganizationType::from($this->organization_type)->portal();
    }

    public function isActive(): bool
    {
        return $this->status === UserStatus::Active;
    }

    public function isLocked(CarbonInterface $now): bool
    {
        return $this->locked_until !== null && $this->locked_until->isAfter($now);
    }

    /**
     * Whether the user works for the given organization.
     */
    public function belongsToOrganization(Merchant|Bank|TayserOrganization $organization): bool
    {
        return $this->organization_type === $organization->getMorphClass()
            && $this->organization_id === $organization->getKey();
    }

    /**
     * The locale mail and notifications to this user are rendered in.
     */
    public function preferredLocale(): string
    {
        return $this->locale ?? (string) config('app.locale');
    }
}
