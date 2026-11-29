<?php

declare(strict_types=1);

namespace App\Support\Catalog\Import;

use App\Enums\Catalog\ProductImportFailure;
use Illuminate\Http\UploadedFile;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\HeadingRowImport;
use Throwable;

/**
 * Reads an import file (MW-2.3): its data rows keyed by column (heading row excluded, blank rows
 * skipped), or why it is unusable: not a spreadsheet, a required column missing, or no rows. Used
 * by the upload screen's row count («N صفاً») and by the queued processing.
 */
final class ProductImportReader
{
    /**
     * @return array<int, array<string, mixed>>|ProductImportFailure
     */
    public static function rows(string|UploadedFile|null $path): array|ProductImportFailure
    {
        if ($path === null) {
            return ProductImportFailure::InvalidFile;
        }

        try {
            $headings = (new HeadingRowImport)->toArray($path)[0][0] ?? [];
            $sheet = Excel::toArray(new ProductImportSheet, $path)[0] ?? [];
        } catch (Throwable) {
            return ProductImportFailure::InvalidFile;
        }

        if (array_diff(ProductImportColumns::REQUIRED, array_map(fn (mixed $heading): string => is_string($heading) ? $heading : '', $headings)) !== []) {
            return ProductImportFailure::ColumnsChanged;
        }

        $rows = array_filter($sheet, fn (array $row): bool => array_filter($row, fn (mixed $cell): bool => $cell !== null && $cell !== '') !== []);

        return $rows === [] ? ProductImportFailure::NoRows : $rows;
    }

    /**
     * The number of data rows, or why the file is unusable.
     */
    public static function count(string|UploadedFile|null $path): int|ProductImportFailure
    {
        $rows = self::rows($path);

        return $rows instanceof ProductImportFailure ? $rows : count($rows);
    }
}
