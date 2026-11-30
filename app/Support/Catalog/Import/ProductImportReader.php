<?php

declare(strict_types=1);

namespace App\Support\Catalog\Import;

use App\Enums\Catalog\ProductImportFailure;
use Illuminate\Http\UploadedFile;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

/**
 * Reads an import file (MW-2.3): its data rows keyed by column (the heading row, in Arabic or with
 * the English keys, names them; blank rows are skipped), or why it is unusable: not a spreadsheet,
 * a required column missing, or no rows. Used by the upload screen's row count («N صفاً») and by
 * the queued processing.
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
            $sheet = Excel::toArray(new ProductImportSheet, $path)[0] ?? [];
        } catch (Throwable) {
            return ProductImportFailure::InvalidFile;
        }

        $columns = array_map(ProductImportColumns::keyFor(...), array_values($sheet[0] ?? []));

        if (array_diff(ProductImportColumns::REQUIRED, array_filter($columns)) !== []) {
            return ProductImportFailure::ColumnsChanged;
        }

        $rows = [];

        // Keyed from 0 at the first data row, so a row's sheet line is its key + 2 even past blank rows.
        foreach (array_values($sheet) as $line => $cells) {
            $row = $line === 0 ? [] : self::keyed($columns, array_values($cells));

            if (array_filter($row, fn (mixed $cell): bool => $cell !== null && $cell !== '') !== []) {
                $rows[$line - 1] = $row;
            }
        }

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

    /**
     * @param  list<string|null>  $columns
     * @param  list<mixed>  $cells
     * @return array<string, mixed>
     */
    private static function keyed(array $columns, array $cells): array
    {
        $row = [];

        foreach ($columns as $index => $column) {
            if ($column !== null) {
                $row[$column] = $cells[$index] ?? null;
            }
        }

        return $row;
    }
}
