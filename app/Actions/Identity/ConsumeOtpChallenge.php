<?php

declare(strict_types=1);

namespace App\Actions\Identity;

use App\Exceptions\Identity\OtpExpired;
use App\Models\OtpChallenge;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Uses up a challenge whose code VerifyOtpChallenge already checked without consuming it, inside
 * the caller's transaction: the code is spent only if the step it confirms commits. A challenge
 * closed, replaced or expired meanwhile refuses like an expired code.
 */
class ConsumeOtpChallenge
{
    use AsAction;

    public function handle(OtpChallenge $challenge): OtpChallenge
    {
        return DB::transaction(function () use ($challenge): OtpChallenge {
            $locked = OtpChallenge::query()->lockForUpdate()->findOrFail($challenge->id);

            if ($locked->isClosed() || $locked->isExhausted() || $locked->isExpired(now())) {
                throw new OtpExpired;
            }

            $locked->forceFill(['consumed_at' => now()])->save();

            return $locked;
        });
    }
}
