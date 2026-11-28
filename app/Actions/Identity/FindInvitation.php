<?php

declare(strict_types=1);

namespace App\Actions\Identity;

use App\Enums\Identity\Portal;
use App\Models\Invitation;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Looks an invitation up by the plain token in its link, within one portal; 404 otherwise.
 */
class FindInvitation
{
    use AsAction;

    public function handle(Portal $portal, string $token): Invitation
    {
        return Invitation::query()
            ->where('token_hash', Invitation::hashToken($token))
            ->where('organization_type', $portal->organizationType()->value)
            ->firstOrFail();
    }
}
