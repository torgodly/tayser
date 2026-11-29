<?php

declare(strict_types=1);

namespace App\States\Transfers\MerchantTransferStatus;

/**
 * The bank executed the transfer and its confirmation reference is awaited.
 */
final class Sent extends MerchantTransferStatus
{
    public static string $name = 'sent';
}
