<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Enums\Catalog\ProductImportFailure;
use App\Exceptions\Catalog\CatalogRefusal;
use App\Models\Category;
use App\Models\ProductImport;
use App\Support\Catalog\Import\ProductImportIssue;
use App\Support\Catalog\Import\ProductImportReader;
use App\Support\Catalog\Import\ProductImportRow;
use App\Support\Catalog\Import\ProductImportWriter;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\App;
use Illuminate\Validation\ValidationException;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Processes a queued product import (MW-2.3 «جاري الاستيراد»): checks the file and its columns,
 * validates every row, applies the valid ones (new products as drafts, existing ones matched by
 * name updated) and records the per-row errors with a downloadable errors file. A file that is
 * not Excel, has changed columns or only bad rows changes nothing. Runs once per import.
 *
 * The row errors are written in the uploader's locale (kept on the import, Arabic by default), also
 * on a queue worker, and the rows processed so far are saved as it goes so the processing screen
 * can poll the progress.
 */
class ProcessProductImport
{
    use AsAction;

    /** Progress is saved after every this many rows (and at the end). */
    public const int PROGRESS_EVERY = 10;

    public function handle(ProductImport $import): ProductImport
    {
        $import = ProductImport::query()->with(['merchant', 'branch', 'uploadedBy', 'media'])->findOrFail($import->id);

        if (! $import->isProcessing()) {
            return $import;
        }

        $previous = App::getLocale();
        App::setLocale($import->locale);

        try {
            return $this->process($import);
        } finally {
            App::setLocale($previous);
        }
    }

    private function process(ProductImport $import): ProductImport
    {
        $rows = ProductImportReader::rows($import->getFirstMedia(ProductImport::SOURCE)?->getPath());

        if ($rows instanceof ProductImportFailure) {
            return FinishProductImport::run($import, $rows, [], 0, 0);
        }

        $import->forceFill(['total_rows' => count($rows), 'processed_rows' => 0])->save();
        $categories = $this->categories();
        $rejected = [];
        $created = $updated = $processed = 0;

        foreach ($rows as $index => $raw) {
            $row = ProductImportRow::parse($index + 2, $raw, $import->merchant, $categories);

            if (! $row->isValid()) {
                $rejected[] = $this->rejected($row, $row->issues);
            } else {
                try {
                    ProductImportWriter::apply($import, $row) ? $created++ : $updated++;
                } catch (CatalogRefusal|ValidationException $refusal) {
                    $rejected[] = $this->rejected($row, ProductImportIssue::fromRefusal($refusal));
                }
            }

            if (++$processed % self::PROGRESS_EVERY === 0) {
                $import->forceFill(['processed_rows' => $processed])->save();
            }
        }

        $import->forceFill(['processed_rows' => $processed]);

        return FinishProductImport::run($import, null, $rejected, $created, $updated);
    }

    /**
     * A refused row for the errors table and file: its cells, the problems and their fixes.
     *
     * @param  list<ProductImportIssue>  $issues
     * @return array{row: int, cells: array<string, string>, messages: list<string>, issues: list<array{problem: string, fix: string, severity: string}>}
     */
    private function rejected(ProductImportRow $row, array $issues): array
    {
        return [
            'row' => $row->number,
            'cells' => $row->cells,
            'messages' => array_map(fn (ProductImportIssue $issue): string => $issue->problem, $issues),
            'issues' => array_map(fn (ProductImportIssue $issue): array => $issue->toArray(), $issues),
        ];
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
