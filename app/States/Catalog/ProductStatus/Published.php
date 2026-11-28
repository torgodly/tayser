<?php

declare(strict_types=1);

namespace App\States\Catalog\ProductStatus;

/**
 * On sale, unless Tayser hides it or the store is not active.
 */
final class Published extends ProductStatus
{
    public static string $name = 'published';

    public function isOnSale(): bool
    {
        return true;
    }
}
