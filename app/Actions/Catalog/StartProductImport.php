<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Models\Branch;
use App\Models\ProductImport;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Accepts an Excel file of products for a branch (MW-2.3 «رفع الملف») and queues its processing
 * after commit; the merchant can carry on while it runs. Only .xlsx/.xls/.csv up to 5 MB, kept on
 * the private disk.
 */
class StartProductImport
{
    use AsAction;

    public function handle(User $actor, Branch $branch, UploadedFile $file, bool $confirmLargePriceChanges = false): ProductImport
    {
        Gate::forUser($actor)->authorize('create', [ProductImport::class, $branch]);

        Validator::make(['file' => $file], [
            'file' => ['required', 'file', 'extensions:xlsx,xls,csv', 'max:'.ProductImport::MAX_KILOBYTES],
        ])->validate();

        return DB::transaction(function () use ($actor, $branch, $file, $confirmLargePriceChanges): ProductImport {
            $import = new ProductImport;
            $import->confirm_large_price_changes = $confirmLargePriceChanges;
            $import->merchant()->associate($branch->merchant_id);
            $import->branch()->associate($branch);
            $import->uploadedBy()->associate($actor)->save();

            $import->addMedia($file)
                ->usingFileName(str()->ulid()->toBase32().'.'.strtolower($file->getClientOriginalExtension()))
                ->toMediaCollection(ProductImport::SOURCE);

            ProcessProductImport::dispatch($import)->afterCommit();

            return $import;
        });
    }
}
