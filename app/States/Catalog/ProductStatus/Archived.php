<?php

declare(strict_types=1);

namespace App\States\Catalog\ProductStatus;

/**
 * Archived instead of deleted: gone from the store, open orders keep their price; restorable.
 */
final class Archived extends ProductStatus
{
    public static string $name = 'archived';
}
