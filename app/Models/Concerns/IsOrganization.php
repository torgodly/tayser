<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Enums\Identity\Portal;
use App\Enums\Organizations\OrganizationType;
use App\Models\ApprovalRequest;
use App\Models\Invitation;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Shared behaviour of the concrete organizations. Each one shares its primary key with a row
 * in the `organizations` registry, which makes the key unique across organization types and
 * usable as the permission team id (ADR 0005).
 */
trait IsOrganization
{
    public static function bootIsOrganization(): void
    {
        static::creating(function (self $organization): void {
            if ($organization->getKey() === null) {
                $organization->setAttribute('id', Organization::query()->create([
                    'type' => $organization->organizationType(),
                ])->getKey());
            }
        });
    }

    public function initializeIsOrganization(): void
    {
        $this->incrementing = false;
    }

    public function organizationType(): OrganizationType
    {
        return OrganizationType::from($this->getMorphClass());
    }

    public function portal(): Portal
    {
        return $this->organizationType()->portal();
    }

    /**
     * @return BelongsTo<Organization, $this>
     */
    public function registryEntry(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'id');
    }

    /**
     * @return MorphMany<User, $this>
     */
    public function users(): MorphMany
    {
        return $this->morphMany(User::class, 'organization');
    }

    /**
     * @return MorphMany<Invitation, $this>
     */
    public function invitations(): MorphMany
    {
        return $this->morphMany(Invitation::class, 'organization');
    }

    /**
     * @return MorphMany<ApprovalRequest, $this>
     */
    public function approvalRequests(): MorphMany
    {
        return $this->morphMany(ApprovalRequest::class, 'organization');
    }
}
