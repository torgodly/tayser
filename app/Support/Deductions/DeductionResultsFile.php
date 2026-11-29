<?php

declare(strict_types=1);

namespace App\Support\Deductions;

use App\Enums\Deductions\CollectionRefusalReason;
use App\Exceptions\Deductions\CollectionRefused;
use Maatwebsite\Excel\Excel as ExcelType;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\HeadingRowImport;
use Throwable;

/**
 * Reads a bank's results file (B-5.1): the heading row must carry the template's required columns
 * and at least one row must have data, otherwise the whole file is refused before any matching
 * (B5-04 «الملف غير صالح»). Amounts are read as exact dinar decimals and kept in dirham.
 */
final class DeductionResultsFile
{
    /**
     * @return array<int, array<string, mixed>> data rows keyed by heading, by spreadsheet row number
     */
    public static function rows(string $absolutePath, string $extension): array
    {
        $type = match (strtolower($extension)) {
            'csv' => ExcelType::CSV,
            'xls' => ExcelType::XLS,
            default => ExcelType::XLSX,
        };

        try {
            $headings = (new HeadingRowImport)->toArray($absolutePath, null, $type)[0][0] ?? [];
            $sheet = Excel::toArray(new DeductionResultsSheet, $absolutePath, null, $type)[0] ?? [];
        } catch (Throwable) {
            throw new CollectionRefused(CollectionRefusalReason::InvalidFile);
        }

        $names = array_map(fn (mixed $heading): string => is_string($heading) ? $heading : '', $headings);

        if (array_diff(DeductionFileColumns::REQUIRED, $names) !== []) {
            throw new CollectionRefused(CollectionRefusalReason::InvalidFile);
        }

        $rows = [];

        foreach ($sheet as $index => $row) {
            if (array_filter($row, fn (mixed $cell): bool => $cell !== null && $cell !== '') !== []) {
                $rows[$index + 2] = $row;
            }
        }

        return $rows === [] ? throw new CollectionRefused(CollectionRefusalReason::InvalidFile) : $rows;
    }

    /**
     * A decimal dinar cell («375.00») in dirham, or null when it is not a valid amount.
     */
    public static function dirham(mixed $cell): ?int
    {
        $text = str_replace(',', '', DeductionFileColumns::text($cell));

        if (preg_match('/^(\d+)(?:\.(\d{1,3}))?$/', $text, $parts) !== 1) {
            return null;
        }

        return (int) $parts[1] * 1000 + (int) str_pad($parts[2] ?? '', 3, '0');
    }

    public static function digits(mixed $cell): string
    {
        return (string) preg_replace('/\D/', '', DeductionFileColumns::text($cell));
    }
}
