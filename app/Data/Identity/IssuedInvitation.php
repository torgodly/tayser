<?php

declare(strict_types=1);

namespace App\Data\Identity;

use App\Models\Invitation;

/**
 * A new invitation and the plain token in its link; only the token's hash is stored.
 */
final readonly class IssuedInvitation
{
    public function __construct(public Invitation $invitation, public string $token) {}
}
