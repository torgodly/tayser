<?php

declare(strict_types=1);

namespace App\States\Transfers\MerchantTransferStatus;

/**
 * Ready for the bank to pay on the transfer day (B-6.1 «جاهز»).
 */
final class Scheduled extends MerchantTransferStatus
{
    public static string $name = 'scheduled';
}
