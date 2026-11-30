<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Enums\Catalog\CatalogNotice;
use App\Enums\Catalog\ProductImportFailure;
use App\Enums\Catalog\ProductImportStatus;
use App\Enums\Governance\AuditEvent;
use App\Models\ProductImport;
use App\Support\Catalog\Import\ProductImportErrors;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Closes a product import with its result (MW-2.3 «نتيجة الاستيراد»): completed when every row
 * went in, partial when some rows were rejected, failed when nothing changed. Stores the errors
 * file, audits the import and notifies the store's product team.
 */
class FinishProductImport
{
    use AsAction;

    /**
     * @param  list<array{row: int, cells: array<string, string>, messages: list<string>, issues: list<array{problem: string, fix: string, severity: string}>}>  $rejected
     */
    public function handle(ProductImport $import, ?ProductImportFailure $failure, array $rejected, int $created, int $updated): ProductImport
    {
        $applied = $created + $updated;
        $failure ??= $applied === 0 ? ProductImportFailure::AllRowsInvalid : null;
        $status = match (true) {
            $failure !== null => ProductImportStatus::Failed,
            $rejected !== [] => ProductImportStatus::Partial,
            default => ProductImportStatus::Completed,
        };

        return DB::transaction(function () use ($import, $failure, $rejected, $created, $updated, $applied, $status): ProductImport {
            $import->fill([
                'status' => $status,
                'total_rows' => $applied + count($rejected),
                'valid_rows' => $applied,
                'error_rows' => count($rejected),
                'created_count' => $created,
                'updated_count' => $updated,
                'row_errors' => array_map($this->rowError(...), $rejected),
                'failure_reason' => $failure,
                'finished_at' => now(),
            ])->save();

            if ($rejected !== []) {
                $this->storeErrorsFile($import, $rejected);
            }

            $this->audit($import);
            NotifyMerchantProductTeam::run($import->merchant, CatalogNotice::ImportFinished, [
                'import' => $import->public_id, 'status' => $status->value, 'created' => $created, 'updated' => $updated, 'errors' => count($rejected),
            ]);

            return $import;
        });
    }

    /**
     * A rejected row as the import keeps it: its line, name and SKU, and its problems with their fixes.
     *
     * @param  array{row: int, cells: array<string, string>, messages: list<string>, issues: list<array{problem: string, fix: string, severity: string}>}  $row
     * @return array{row: int, name: string|null, sku: string|null, messages: list<string>, issues: list<array{problem: string, fix: string, severity: string}>}
     */
    private function rowError(array $row): array
    {
        $cell = fn (string $column): ?string => ($row['cells'][$column] ?? '') === '' ? null : $row['cells'][$column];

        return ['row' => $row['row'], 'name' => $cell('name'), 'sku' => $cell('sku'), 'messages' => $row['messages'], 'issues' => $row['issues']];
    }

    /**
     * @param  list<array{row: int, cells: array<string, string>, messages: list<string>, issues: list<array{problem: string, fix: string, severity: string}>}>  $rejected
     */
    private function storeErrorsFile(ProductImport $import, array $rejected): void
    {
        $path = "imports/{$import->public_id}-errors.xlsx";
        Excel::store(new ProductImportErrors($rejected), $path, 'local');

        $import->addMediaFromDisk($path, 'local')->usingFileName("{$import->public_id}-errors.xlsx")->toMediaCollection(ProductImport::ERRORS);
    }

    private function audit(ProductImport $import): void
    {
        RecordAuditEntry::run(new AuditRecord(
            event: AuditEvent::ProductsImported,
            actor: $import->uploadedBy,
            organization: $import->merchant,
            subject: $import,
            after: $import->only(['status', 'total_rows', 'created_count', 'updated_count', 'error_rows']),
        ));
    }
}
