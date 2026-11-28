<?php

declare(strict_types=1);

namespace App\Exports\Ledger;

use Maatwebsite\Excel\Events\AfterSheet;

/**
 * Arabic ledger sheets read right to left with a bold header row.
 */
trait RightToLeftSheet
{
    /**
     * @return array<class-string, callable>
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();
                $sheet->setRightToLeft(true);
                $sheet->getStyle('1:1')->getFont()->setBold(true);
            },
        ];
    }

    /**
     * @param  list<string>  $keys
     * @return list<string>
     */
    private static function arabicHeadings(array $keys): array
    {
        return array_map(fn (string $key): string => __("ledger.export.{$key}", locale: 'ar'), $keys);
    }
}
