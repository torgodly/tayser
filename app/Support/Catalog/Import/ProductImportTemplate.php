<?php

declare(strict_types=1);

namespace App\Support\Catalog\Import;

use App\Models\Category;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;

/**
 * The downloadable import template (MW-2.3 «قالب منتجات تيسير شوب.xlsx»): a right-to-left sheet
 * with the Arabic heading row and one example row to overwrite. Prices are in dinar (e.g.
 * 3750.00), plan months a comma list of 3, 6 and 12 (empty: all the store offers), the category
 * its Arabic or English name, the brand free text and the warranty whole months.
 */
final class ProductImportTemplate implements FromArray, ShouldAutoSize, WithEvents, WithHeadings, WithTitle
{
    /** The download's file name, as the upload window shows it (sent as `filename*=UTF-8''…`). */
    public const string FILE_NAME = 'قالب منتجات تيسير شوب.xlsx';

    /** The plain `filename` for clients that cannot read the UTF-8 one. */
    public const string ASCII_FILE_NAME = 'tayser-products-template.xlsx';

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return ProductImportColumns::headings();
    }

    /**
     * One example row, in the template's column order.
     *
     * @return list<list<string>>
     */
    public function array(): array
    {
        $category = Category::query()->where('is_active', true)->where('installments_allowed', true)->orderBy('id')->first();

        return [[
            'سامسونج Galaxy A55',
            'SM-A556',
            $category->name_ar ?? 'جوالات',
            '3750.00',
            '3600.00',
            '8',
            '3,6,12',
            'شاشة 6.6 بوصة، ذاكرة 256GB',
            'سامسونج',
            '12',
        ]];
    }

    public function title(): string
    {
        return 'المنتجات';
    }

    /**
     * @return array<class-string, callable>
     */
    public function registerEvents(): array
    {
        return [AfterSheet::class => fn (AfterSheet $event) => $event->sheet->getDelegate()->setRightToLeft(true)];
    }
}
