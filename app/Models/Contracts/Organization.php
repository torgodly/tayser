<?php

declare(strict_types=1);

namespace App\Models\Contracts;

use App\Enums\Identity\Portal;
use App\Enums\Organizations\OrganizationType;
use App\Models\ApprovalRequest;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * A merchant, a bank or Tayser: anything staff users belong to (ADR 0001 §2).
 *
 * @property int $id
 * @property string $public_id
 */
interface Organization
{
    public function organizationType(): OrganizationType;

    public function portal(): Portal;

    public function displayName(): string;

    /**
     * @return MorphMany<User, covariant \Illuminate\Database\Eloquent\Model>
     */
    public function users(): MorphMany;

    /**
     * @return MorphMany<Invitation, covariant \Illuminate\Database\Eloquent\Model>
     */
    public function invitations(): MorphMany;

    /**
     * @return MorphMany<ApprovalRequest, covariant \Illuminate\Database\Eloquent\Model>
     */
    public function approvalRequests(): MorphMany;
}
