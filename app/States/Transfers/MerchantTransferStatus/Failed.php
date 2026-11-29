<?php

declare(strict_types=1);

namespace App\States\Transfers\MerchantTransferStatus;

/**
 * The bank's payments system did not answer; nothing was paid (B6-06 «تعذّر»).
 */
final class Failed extends MerchantTransferStatus
{
    public static string $name = 'failed';
}
