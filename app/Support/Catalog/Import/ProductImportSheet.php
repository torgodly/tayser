<?php

declare(strict_types=1);

namespace App\Support\Catalog\Import;

use Maatwebsite\Excel\Concerns\ToArray;
use Maatwebsite\Excel\Concerns\WithCalculatedFormulas;

/**
 * Reads a product import file's cells as they are, heading row included: ProductImportReader maps
 * the Arabic or English headings to the template's columns itself.
 */
final class ProductImportSheet implements ToArray, WithCalculatedFormulas
{
    /**
     * @param  array<int, array<int, mixed>>  $array
     */
    public function array(array $array): void
    {
        // Rows are read with Excel::toArray(); nothing to do per chunk.
    }
}
