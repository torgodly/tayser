<?php

declare(strict_types=1);

namespace App\Data\Catalog;

/**
 * The MW-2.0 list filters: a KPI tab and a search on name or SKU.
 */
final readonly class ProductFilter
{
    public const string ALL = 'all';

    public const string DRAFTS = 'drafts';

    public const string PUBLISHED = 'published';

    public const string ARCHIVED = 'archived';

    public const string CASH_ONLY = 'cash_only';

    public const string RUNNING_LOW = 'running_low';

    public const array TABS = [self::ALL, self::DRAFTS, self::PUBLISHED, self::ARCHIVED, self::CASH_ONLY, self::RUNNING_LOW];

    public function __construct(
        public string $tab = self::ALL,
        public ?string $search = null,
        public int $perPage = 25,
    ) {}
}
