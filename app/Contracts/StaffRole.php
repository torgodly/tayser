<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Enums\Identity\Portal;
use BackedEnum;

/**
 * A role a staff user holds inside their organization (ADR 0001 §3). Roles are global
 * templates; assignments are scoped to the organization (the permission team).
 */
interface StaffRole extends BackedEnum
{
    public function portal(): Portal;

    /**
     * The stored role name, prefixed by portal so names never collide: `merchant.owner`.
     */
    public function roleName(): string;

    /**
     * @return list<BackedEnum>
     */
    public function permissions(): array;

    /**
     * The roles a holder of this role may invite (docs/spec/*-web.md §1). InviteUser also
     * requires the invited role's permissions to be a subset of the inviter's.
     *
     * @return list<StaffRole>
     */
    public function invitableRoles(): array;

    /**
     * Whether this role administers its organization; the last active one can never be suspended.
     */
    public function isAdministrator(): bool;
}
