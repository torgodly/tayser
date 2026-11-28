<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Enums\Identity\BankRole;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\TayserRole;
use App\Models\Bank;
use App\Models\User;
use Closure;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\Gate;

/**
 * Helpers for role-by-ability policy matrices: actors built relative to a subject's bank, and each
 * ability's outcome as one word.
 */
final class PolicyMatrix
{
    /**
     * allow, deny (403) or missing (404).
     */
    public static function outcome(User $actor, string $ability, mixed $subject): string
    {
        $response = Gate::forUser($actor)->inspect($ability, $subject);
        assert($response instanceof Response);

        return match (true) {
            $response->allowed() => 'allow',
            $response->status() === 404 => 'missing',
            default => 'deny',
        };
    }

    /**
     * A bank role inside the subject's bank ('own') or another bank ('other'); Tayser and merchant
     * roles get their own organization.
     *
     * @return Closure(Bank): User
     */
    public static function actor(BankRole|TayserRole|MerchantRole $role, string $where = 'own', bool $suspended = false): Closure
    {
        return function (Bank $bank) use ($role, $where, $suspended): User {
            $organization = $role instanceof BankRole ? ($where === 'own' ? $bank : Bank::factory()->create()) : null;
            $factory = User::factory()->withRole($role, $organization);

            return ($suspended ? $factory->suspended() : $factory)->create();
        };
    }
}
