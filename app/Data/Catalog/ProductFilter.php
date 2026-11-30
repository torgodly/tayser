<?php

declare(strict_types=1);

namespace App\Data\Catalog;

use App\Models\Branch;
use App\Models\Category;

/**
 * The MW-2.0 list filters: a KPI tab, a search on name or SKU, a category, the branch whose
 * stock the owner looks at (branch-bound staff always see their own branch) and the «سعرك» sort.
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

    /** «سعرك» sorted low to high (`price`) or high to low (`-price`); null keeps the latest edits first. */
    public const array SORTS = ['price', '-price'];

    public function __construct(
        public string $tab = self::ALL,
        public ?string $search = null,
        public int $perPage = 25,
        public ?Category $category = null,
        public ?Branch $branch = null,
        public ?string $sort = null,
    ) {}
}
