<?php

declare(strict_types=1);

namespace App\Data\Catalog;

/**
 * A new category's names and the ways of paying it allows (A-6.2).
 */
final readonly class CategoryDetails
{
    public function __construct(
        public string $nameAr,
        public string $nameEn,
        public bool $installmentsAllowed = true,
        public bool $cashAllowed = true,
    ) {}
}
