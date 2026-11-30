<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Http\Portals\PortalContext;
use App\Models\Merchant;
use App\Models\Product;
use App\Models\User;
use App\Support\Catalog\Import\ProductImportTemplate;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * The import template (MW-2.3 «تحميل القالب») for staff who may add products; the future route
 * downloads it with Excel::download().
 */
class DownloadProductImportTemplate
{
    use AsAction;

    public function handle(User $actor, Merchant $merchant): ProductImportTemplate
    {
        Gate::forUser($actor)->authorize('create', [Product::class, $merchant]);

        return new ProductImportTemplate;
    }

    public function asController(ActionRequest $request): BinaryFileResponse
    {
        [$actor, $merchant] = PortalContext::merchantStaff($request);

        return Excel::download($this->handle($actor, $merchant), ProductImportTemplate::FILE_NAME);
    }
}
