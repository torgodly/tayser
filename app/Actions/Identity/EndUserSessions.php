<?php

declare(strict_types=1);

namespace App\Actions\Identity;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Signs a user out everywhere by deleting their server-side sessions (database session driver).
 */
class EndUserSessions
{
    use AsAction;

    public function handle(User $user): int
    {
        if (config('session.driver') !== 'database') {
            return 0;
        }

        return DB::table((string) config('session.table', 'sessions'))->where('user_id', $user->getKey())->delete();
    }
}
