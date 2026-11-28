<?php

declare(strict_types=1);

namespace App\Data\Identity;

use App\Models\TrustedDevice;
use App\Models\User;

/**
 * A staff member whose phone and password were accepted, and the trusted browser they used, if any.
 */
final readonly class StaffCredentials
{
    public function __construct(public User $user, public ?TrustedDevice $device) {}
}
