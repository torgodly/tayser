<?php

declare(strict_types=1);

namespace App\Support\Catalog\Import;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

/**
 * The downloadable import template (MW-2.3 «تحميل القالب»): the heading row only. Prices are in
 * dinar (e.g. 3750.00), plan months a comma list of 3, 6 and 12 (empty: all the store offers),
 * the category its Arabic or English name, the brand free text and the warranty whole months.
 */
final class ProductImportTemplate implements FromArray, ShouldAutoSize, WithHeadings
{
    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return ProductImportColumns::ALL;
    }

    /**
     * @return array<int, array<int, string>>
     */
    public function array(): array
    {
        return [];
    }
}
