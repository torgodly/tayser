<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Contracts\StaffRole;
use App\Support\Permissions\PermissionTeam;
use BackedEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphPivot;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Query\Builder as QueryBuilder;
use InvalidArgumentException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Spatie\Permission\Support\Config;
use Spatie\Permission\Traits\HasRoles;

/**
 * spatie/laravel-permission in teams mode where the team is always the user's own
 * organization (ADR 0005). Reads are scoped to that team whatever the global team id is, so
 * `$user->can()` is correct in HTTP, queues, commands and tests alike.
 */
trait HasOrganizationRoles
{
    use HasRoles;

    /**
     * The user's roles: global role templates or roles of their own organization, assigned in
     * their own organization. Eager loading builds this on a blank model, where the pivot
     * filter is dropped; that is safe because assignments are only ever written with the
     * user's own organization as the team (assignStaffRole).
     *
     * @return MorphToMany<Role, $this, MorphPivot>
     */
    public function roles(): BelongsToMany
    {
        $team = Config::teamForeignKey();
        $relation = $this->morphToMany(Role::class, 'model', Config::modelHasRolesTable(), Config::morphKey(), app(PermissionRegistrar::class)->pivotRole)
            ->withPivot($team)
            ->where(fn (Builder $query): Builder => $query
                ->whereNull(Config::rolesTable().'.'.$team)
                ->orWhereColumn(Config::rolesTable().'.'.$team, Config::modelHasRolesTable().'.'.$team));

        return $this->ownTeamOrNull() === null ? $relation : $relation->wherePivot($team, $this->ownTeamOrNull());
    }

    /**
     * The user's direct permissions, scoped like roles().
     *
     * @return MorphToMany<Permission, $this, MorphPivot>
     */
    public function permissions(): BelongsToMany
    {
        $team = Config::teamForeignKey();
        $relation = $this->morphToMany(Permission::class, 'model', Config::modelHasPermissionsTable(), Config::morphKey(), app(PermissionRegistrar::class)->pivotPermission)
            ->withPivot($team);

        return $this->ownTeamOrNull() === null ? $relation : $relation->wherePivot($team, $this->ownTeamOrNull());
    }

    /**
     * Gives the user exactly this role inside their organization.
     */
    public function assignStaffRole(StaffRole $role): void
    {
        if ($role->portal() !== $this->portal()) {
            throw new InvalidArgumentException("Role [{$role->roleName()}] does not belong to the {$this->portal()->value} portal.");
        }

        PermissionTeam::using($this->permissionTeamId(), fn (): static => $this->syncRoles([$role->roleName()]));
        $this->unsetRelation('roles');
    }

    /**
     * The staff role the user holds, or null when none is assigned yet.
     */
    public function staffRole(): ?StaffRole
    {
        $name = $this->roles->first()?->name;

        foreach ($this->portal()->roles() as $role) {
            if ($role->roleName() === $name) {
                return $role;
            }
        }

        return null;
    }

    /**
     * Users that hold a permission through a role in their own organization.
     *
     * @param  Builder<static>  $query
     */
    public function scopeHoldingPermission(Builder $query, BackedEnum $permission): void
    {
        $query->whereExists(fn (QueryBuilder $assignment): QueryBuilder => $this->ownAssignments($assignment)
            ->join(Config::roleHasPermissionsTable().' as role_grant', 'role_grant.role_id', '=', 'assignment.role_id')
            ->join(Config::permissionsTable().' as granted', 'granted.id', '=', 'role_grant.permission_id')
            ->where('granted.name', $permission->value));
    }

    /**
     * Users that hold one of the staff roles in their own organization.
     *
     * @param  Builder<static>  $query
     * @param  list<StaffRole>  $roles
     */
    public function scopeHoldingStaffRole(Builder $query, array $roles): void
    {
        $query->whereExists(fn (QueryBuilder $assignment): QueryBuilder => $this->ownAssignments($assignment)
            ->join(Config::rolesTable().' as held', 'held.id', '=', 'assignment.role_id')
            ->whereIn('held.name', array_map(fn (StaffRole $role): string => $role->roleName(), $roles)));
    }

    /**
     * Role assignments of the outer query's user, inside that user's own organization.
     */
    private function ownAssignments(QueryBuilder $assignment): QueryBuilder
    {
        return $assignment->selectRaw('1')
            ->from(Config::modelHasRolesTable().' as assignment')
            ->whereColumn('assignment.model_id', $this->qualifyColumn('id'))
            ->where('assignment.model_type', $this->getMorphClass())
            ->whereColumn('assignment.'.Config::teamForeignKey(), $this->qualifyColumn('organization_id'));
    }

    /**
     * The user's organization, or null on the blank model Eloquent uses to build eager loads.
     */
    private function ownTeamOrNull(): ?int
    {
        $organizationId = $this->getAttributes()['organization_id'] ?? null;

        return is_int($organizationId) ? $organizationId : null;
    }

    /**
     * The team every role assignment of this user is written with: their own organization.
     */
    protected function permissionTeamId(): int
    {
        return $this->organization_id;
    }
}
