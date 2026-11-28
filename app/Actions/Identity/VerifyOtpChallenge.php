<?php

declare(strict_types=1);

namespace App\Actions\Identity;

use App\Exceptions\Identity\OtpExpired;
use App\Exceptions\Identity\OtpInvalid;
use App\Models\OtpChallenge;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Checks a code against its challenge and consumes it on success. Each wrong code uses one of
 * 3 attempts; an expired, replaced or used-up challenge needs a new code.
 */
class VerifyOtpChallenge
{
    use AsAction;

    public function handle(OtpChallenge $challenge, string $code): OtpChallenge
    {
        $outcome = DB::transaction(function () use ($challenge, $code): string {
            $locked = OtpChallenge::query()->lockForUpdate()->findOrFail($challenge->id);

            if ($locked->isClosed() || $locked->isExhausted() || $locked->isExpired(now())) {
                return 'expired';
            }

            if (Hash::check($code, $locked->code_hash)) {
                $locked->forceFill(['consumed_at' => now()])->save();

                return 'consumed';
            }

            $locked->forceFill(['attempts' => $locked->attempts + 1])->save();

            return 'invalid';
        });

        $challenge->refresh();

        return match ($outcome) {
            'consumed' => $challenge,
            'invalid' => throw new OtpInvalid($challenge->remainingAttempts()),
            default => throw new OtpExpired,
        };
    }
}
