<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Enums\Catalog\ProductImportFailure;
use App\Http\Portals\PortalContext;
use App\Models\Merchant;
use App\Models\Product;
use App\Models\ProductImport;
use App\Models\User;
use App\Support\Catalog\Import\ProductImportReader;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * «N صفاً» on the upload screen (MW-2.3 «رفع الملف»): reads the picked file without keeping it and
 * says how many product rows it has, or why it would be refused whole (not a spreadsheet, columns
 * changed, no rows), before the merchant starts the import. JSON.
 */
class CountProductImportRows
{
    use AsAction;

    /**
     * @return array{rows: int, failure_reason: string|null, failure: string|null}
     */
    public function handle(User $actor, Merchant $merchant, UploadedFile $file): array
    {
        Gate::forUser($actor)->authorize('create', [Product::class, $merchant]);

        Validator::make(['file' => $file], [
            'file' => ['required', 'file', 'extensions:xlsx,xls,csv', 'max:'.ProductImport::MAX_KILOBYTES],
        ])->validate();

        $rows = ProductImportReader::count($file);

        return $rows instanceof ProductImportFailure
            ? ['rows' => 0, 'failure_reason' => $rows->value, 'failure' => $rows->label()]
            : ['rows' => $rows, 'failure_reason' => null, 'failure' => null];
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return ['file' => ['required', 'file']];
    }

    public function asController(ActionRequest $request): JsonResponse
    {
        [$actor, $merchant] = PortalContext::merchantStaff($request);
        $file = $request->file('file');
        abort_unless($file instanceof UploadedFile, 422);

        return response()->json($this->handle($actor, $merchant, $file));
    }
}
