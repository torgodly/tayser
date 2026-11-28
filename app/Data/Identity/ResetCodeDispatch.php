<?php

declare(strict_types=1);

namespace App\Data\Identity;

use App\Models\OtpChallenge;
use Carbon\CarbonImmutable;

/**
 * The outcome of a reset-code request: the challenge (none for numbers without an account) and
 * when the next code may be requested, which is shown identically for every number.
 */
final readonly class ResetCodeDispatch
{
    public function __construct(public ?OtpChallenge $challenge, public CarbonImmutable $resendAvailableAt) {}
}
