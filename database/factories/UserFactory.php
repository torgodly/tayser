<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Actions\Identity\SyncPermissionCatalogue;
use App\Contracts\StaffRole;
use App\Enums\Identity\Portal;
use App\Enums\Identity\UserStatus;
use App\Models\Bank;
use App\Models\Branch;
use App\Models\Contracts\Organization;
use App\Models\Merchant;
use App\Models\TayserOrganization;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The password every factory user signs in with.
     */
    public const string PASSWORD = 'correct-horse-battery';

    protected static ?string $passwordHash = null;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'phone' => fake()->unique()->numerify('+21891#######'),
            'email' => null,
            'password' => static::$passwordHash ??= Hash::make(self::PASSWORD),
            'organization_type' => 'merchant',
            'organization_id' => Merchant::factory(),
            'status' => UserStatus::Active,
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * A member of the given organization.
     */
    public function memberOf(Organization&Model $organization): static
    {
        return $this->state([
            'organization_type' => $organization->getMorphClass(),
            'organization_id' => $organization->getKey(),
        ]);
    }

    /**
     * A member of a merchant branch (and so of its merchant).
     */
    public function inBranch(Branch $branch): static
    {
        return $this->state([
            'organization_type' => 'merchant',
            'organization_id' => $branch->merchant_id,
            'branch_id' => $branch->id,
        ]);
    }

    /**
     * A staff member holding the role; a new organization of the role's portal is created unless
     * one is given.
     */
    public function withRole(StaffRole $role, (Organization&Model)|null $organization = null): static
    {
        $factory = $organization === null ? $this->forPortal($role->portal()) : $this->memberOf($organization);

        return $factory->afterCreating(function (User $user) use ($role): void {
            if (! Role::query()->where('name', $role->roleName())->exists()) {
                SyncPermissionCatalogue::run();
            }

            $user->assignStaffRole($role);
        });
    }

    public function forPortal(Portal $portal): static
    {
        return $this->state(fn (): array => [
            'organization_type' => $portal->organizationType()->value,
            'organization_id' => match ($portal) {
                Portal::Merchant => Merchant::factory(),
                Portal::Bank => Bank::factory(),
                Portal::Admin => TayserOrganization::query()->first() ?? TayserOrganization::factory(),
            },
        ]);
    }

    public function invited(): static
    {
        return $this->state(['status' => UserStatus::Invited, 'password' => null]);
    }

    public function suspended(): static
    {
        return $this->state([
            'status' => UserStatus::Suspended,
            'suspended_at' => now(),
            'suspension_reason' => 'Left the company',
        ]);
    }

    public function locked(int $minutes = 15): static
    {
        return $this->state(['locked_until' => now()->addMinutes($minutes)]);
    }
}
