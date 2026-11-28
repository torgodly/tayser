<?php

declare(strict_types=1);

namespace App\Data\Identity;

use App\Models\TrustedDevice;

/**
 * A newly trusted device and the plain token for its cookie; the token is never stored.
 */
final readonly class IssuedDeviceToken
{
    public function __construct(public TrustedDevice $device, public string $token) {}
}
