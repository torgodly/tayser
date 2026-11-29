<?php

declare(strict_types=1);

namespace App\States\Transfers\MerchantTransferStatus;

/**
 * The bank confirmed the transfer with its reference (GS8-01 «منفّذ»).
 */
final class Received extends MerchantTransferStatus
{
    public static string $name = 'received';
}
