<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Enums\Locale;
use App\Http\Portals\PortalContext;
use App\Models\Branch;
use App\Models\ProductImport;
use App\Models\User;
use App\Support\Catalog\Import\ProductImportReader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Accepts an Excel file of products for a branch (MW-2.3 «رفع الملف») and queues its processing
 * after commit; the merchant can carry on while it runs. Only .xlsx/.xls/.csv up to 5 MB, kept on
 * the private disk. The rows are counted now (the progress total) and the uploader's locale is
 * kept for the row errors the queue worker writes.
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
            $rows = ProductImportReader::count($file);
            $import = new ProductImport;
            $import->forceFill([
                'confirm_large_price_changes' => $confirmLargePriceChanges,
                'locale' => $actor->locale ?? Locale::Arabic->value,
                'total_rows' => is_int($rows) ? $rows : 0,
            ]);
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

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file'],
            'branch' => ['nullable', 'string'],
            'confirm_large_price_changes' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * «ابدأ الاستيراد» (MW-2.3): branch-bound staff import into their branch, the owner picks one.
     */
    public function asController(ActionRequest $request): RedirectResponse
    {
        [$actor, $merchant] = PortalContext::merchantStaff($request);
        $branchId = $request->validated('branch');
        $branch = $actor->branch_id !== null
            ? $merchant->branches()->whereKey($actor->branch_id)->firstOrFail()
            : $merchant->branches()->when(is_string($branchId), fn ($scoped) => $scoped->where('public_id', $branchId))->orderBy('id')->firstOrFail();
        $file = $request->file('file');
        abort_unless($file instanceof UploadedFile, 422);

        $import = $this->handle($actor, $branch, $file, $request->boolean('confirm_large_price_changes'));

        return to_route('merchant.products', ['import' => $import->public_id]);
    }
}
