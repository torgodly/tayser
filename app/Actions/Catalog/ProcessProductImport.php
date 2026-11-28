<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Enums\Catalog\ProductImportFailure;
use App\Exceptions\Catalog\CatalogRefusal;
use App\Models\Category;
use App\Models\ProductImport;
use App\Support\Catalog\Import\ProductImportColumns;
use App\Support\Catalog\Import\ProductImportRow;
use App\Support\Catalog\Import\ProductImportSheet;
use App\Support\Catalog\Import\ProductImportWriter;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Lorisleiva\Actions\Concerns\AsAction;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\HeadingRowImport;
use Throwable;

/**
 * Processes a queued product import (MW-2.3 «جاري الاستيراد»): checks the file and its columns,
 * validates every row, applies the valid ones (new products as drafts, existing ones matched by
 * name updated) and records the per-row errors with a downloadable errors file. A file that is
 * not Excel, has changed columns or only bad rows changes nothing. Runs once per import.
 */
class ProcessProductImport
{
    use AsAction;

    public function handle(ProductImport $import): ProductImport
    {
        $import = ProductImport::query()->with(['merchant', 'branch', 'uploadedBy', 'media'])->findOrFail($import->id);

        if (! $import->isProcessing()) {
            return $import;
        }

        $rows = $this->readRows($import);

        if ($rows instanceof ProductImportFailure) {
            return FinishProductImport::run($import, $rows, [], 0, 0);
        }

        $categories = $this->categories();
        $rejected = [];
        $created = $updated = 0;

        foreach ($rows as $index => $raw) {
            $row = ProductImportRow::parse($index + 2, $raw, $import->merchant, $categories);

            if (! $row->isValid()) {
                $rejected[] = ['row' => $row->number, 'cells' => $row->cells, 'messages' => $row->errors];

                continue;
            }

            try {
                ProductImportWriter::apply($import, $row) ? $created++ : $updated++;
            } catch (CatalogRefusal|ValidationException $refusal) {
                $rejected[] = ['row' => $row->number, 'cells' => $row->cells, 'messages' => ProductImportWriter::messagesOf($refusal)];
            }
        }

        return FinishProductImport::run($import, null, $rejected, $created, $updated);
    }

    /**
     * The data rows (heading row excluded, blank rows skipped), or why the file is unusable.
     *
     * @return array<int, array<string, mixed>>|ProductImportFailure
     */
    private function readRows(ProductImport $import): array|ProductImportFailure
    {
        $path = $import->getFirstMedia(ProductImport::SOURCE)?->getPath();

        try {
            $headings = $path === null ? [] : (new HeadingRowImport)->toArray($path)[0][0] ?? [];
            $sheet = $path === null ? [] : Excel::toArray(new ProductImportSheet, $path)[0] ?? [];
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
     * @return Collection<string, Category>
     */
    private function categories(): Collection
    {
        $active = Category::query()->where('is_active', true)->get();

        return $active->keyBy(fn (Category $category): string => mb_strtolower($category->name_ar))
            ->union($active->keyBy(fn (Category $category): string => mb_strtolower($category->name_en)));
    }

    public function asJob(ProductImport $import): void
    {
        $this->handle($import);
    }
}
