<?php

declare(strict_types=1);

namespace App\States\Transfers\MerchantTransferStatus;

/**
 * Held while the store's account is not confirmed or is being changed (GS8-02 «موقوف»).
 */
final class Paused extends MerchantTransferStatus
{
    public static string $name = 'paused';
}
