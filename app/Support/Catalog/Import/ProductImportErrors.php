<?php

declare(strict_types=1);

namespace App\Support\Catalog\Import;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

/**
 * The errors file of an import (MW-2.3 «ملف للتصحيح»): each rejected row's original cells
 * followed by what to fix.
 */
final class ProductImportErrors implements FromArray, ShouldAutoSize, WithHeadings
{
    /**
     * @param  list<array{row: int, cells: array<string, string>, messages: list<string>}>  $rejected
     */
    public function __construct(private readonly array $rejected) {}

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return ['row', ...ProductImportColumns::ALL, 'errors'];
    }

    /**
     * @return list<list<int|string>>
     */
    public function array(): array
    {
        return array_map(fn (array $row): array => [
            $row['row'],
            ...array_map(fn (string $column): string => $row['cells'][$column] ?? '', ProductImportColumns::ALL),
            implode(' | ', $row['messages']),
        ], $this->rejected);
    }
}
