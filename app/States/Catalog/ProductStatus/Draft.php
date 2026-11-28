<?php

declare(strict_types=1);

namespace App\States\Catalog\ProductStatus;

/**
 * Being prepared; never shown to customers.
 */
final class Draft extends ProductStatus
{
    public static string $name = 'draft';
}
