<?php

declare(strict_types=1);

namespace App\Data\Identity;

use App\Contracts\StaffRole;
use App\Models\Branch;
use Propaganistas\LaravelPhone\PhoneNumber;

/**
 * Who to invite, in which role and (for merchant staff below owner) which branch.
 */
final readonly class StaffInvitation
{
    public function __construct(
        public string $name,
        public PhoneNumber $phone,
        public StaffRole $role,
        public ?Branch $branch = null,
    ) {}
}
