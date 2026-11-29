<?php

declare(strict_types=1);

namespace App\Data\Deductions;

use Illuminate\Pagination\LengthAwarePaginator;

/**
 * A collection screen's data: its KPI tabs and header figures, and one page of allow-listed rows.
 */
final readonly class CollectionPage
{
    /**
     * @param  array<string, mixed>  $summary
     * @param  LengthAwarePaginator<int, array<string, mixed>>  $items
     */
    public function __construct(public array $summary, public LengthAwarePaginator $items) {}
}
