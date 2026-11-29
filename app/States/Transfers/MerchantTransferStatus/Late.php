<?php

declare(strict_types=1);

namespace App\States\Transfers\MerchantTransferStatus;

/**
 * The transfer day passed without payment (MW-6.3 «تحويل متأخر»).
 */
final class Late extends MerchantTransferStatus
{
    public static string $name = 'late';
}
