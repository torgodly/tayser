<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Http\Portals\PortalContext;
use App\Models\ProductImport;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * «تحميل ملف الأخطاء» (MW-2.3): the rejected rows of an import with their reasons, as .xlsx, for the
 * staff who may see the import.
 */
class DownloadProductImportErrors
{
    use AsAction;

    public function handle(User $actor, ProductImport $import): ?Media
    {
        Gate::forUser($actor)->authorize('view', $import);

        return $import->getFirstMedia(ProductImport::ERRORS);
    }

    public function asController(ActionRequest $request, ProductImport $import): BinaryFileResponse
    {
        [$actor, $merchant] = PortalContext::merchantStaff($request);
        abort_unless($import->merchant_id === $merchant->id, 404);
        $file = $this->handle($actor, $import) ?? abort(404);

        return response()->download($file->getPath(), $file->file_name);
    }
}
