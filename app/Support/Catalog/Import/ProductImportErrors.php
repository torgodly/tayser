<?php

declare(strict_types=1);

namespace App\Support\Catalog\Import;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;

/**
 * The errors file of an import (MW-2.3 «ملف للتصحيح»), one right-to-left sheet named «الأخطاء»: each rejected row's line,
 * its original cells under the template's Arabic headings, then the problem and its fix. Fixed
 * rows re-import as they are (the extra columns are ignored).
 */
final class ProductImportErrors implements FromArray, ShouldAutoSize, WithEvents, WithHeadings, WithTitle
{
    /**
     * @param  list<array{row: int, cells: array<string, string>, messages: list<string>, issues: list<array{problem: string, fix: string, severity: string}>}>  $rejected
     */
    public function __construct(private readonly array $rejected) {}

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [(string) __('catalog.import.errors_file.row'), ...ProductImportColumns::headings(), (string) __('catalog.import.errors_file.problem'), (string) __('catalog.import.errors_file.fix')];
    }

    /**
     * @return list<list<int|string>>
     */
    public function array(): array
    {
        return array_map(fn (array $row): array => [
            $row['row'],
            ...array_map(fn (string $column): string => $row['cells'][$column] ?? '', ProductImportColumns::ALL),
            implode(' | ', array_column($row['issues'], 'problem')),
            implode(' | ', array_column($row['issues'], 'fix')),
        ], $this->rejected);
    }

    /** The sheet's tab, in the import's language («الأخطاء»). */
    public function title(): string
    {
        return (string) __('catalog.import.errors_file.sheet');
    }

    /**
     * @return array<class-string, callable>
     */
    public function registerEvents(): array
    {
        return [AfterSheet::class => fn (AfterSheet $event) => $event->sheet->getDelegate()->setRightToLeft(true)];
    }
}
