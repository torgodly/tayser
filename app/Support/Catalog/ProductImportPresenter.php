<?php

declare(strict_types=1);

namespace App\Support\Catalog;

use App\Models\ProductImport;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * One Excel import as MW-2.3 shows it while it runs and once it ends: the file, the row totals,
 * the new and updated counts, the rejected rows with their reasons and whether an errors file
 * can be downloaded.
 */
final class ProductImportPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function details(ProductImport $import): array
    {
        $import->loadMissing(['branch', 'media']);

        return [
            'public_id' => $import->public_id,
            'status' => $import->status->value,
            'file_name' => self::originalName($import->getFirstMedia(ProductImport::SOURCE)),
            'branch' => $import->branch->name,
            'total_rows' => $import->total_rows,
            'processed_rows' => $import->processed_rows,
            'valid_rows' => $import->valid_rows,
            'error_rows' => $import->error_rows,
            'created_count' => $import->created_count,
            'updated_count' => $import->updated_count,
            'failure_reason' => $import->failure_reason?->value,
            'row_errors' => array_map(fn (array $row): array => [
                'row' => $row['row'],
                'name' => $row['name'] ?? null,
                'sku' => $row['sku'] ?? null,
                'messages' => $row['messages'],
                // Imports finished before the fixes were recorded only have their messages.
                'issues' => $row['issues'] ?? array_map(fn (string $message): array => ['problem' => $message, 'fix' => (string) __('catalog.import.fixes.default'), 'severity' => 'error'], $row['messages']),
            ], $import->row_errors ?? []),
            'has_errors_file' => $import->getFirstMedia(ProductImport::ERRORS) !== null,
            'created_at' => $import->created_at->toIso8601String(),
        ];
    }

    /**
     * The name the merchant's file had; stored files get random names.
     */
    public static function originalName(?Media $media): ?string
    {
        return $media === null ? null : $media->name.'.'.$media->extension;
    }
}
