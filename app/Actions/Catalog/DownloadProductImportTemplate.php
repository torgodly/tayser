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
use Symfony\Component\HttpFoundation\HeaderUtils;

/**
 * The import template (MW-2.3 «تحميل القالب») for staff who may add products, downloaded as
 * «قالب منتجات تيسير شوب.xlsx»: the Arabic name in `filename*=UTF-8''…` with an ASCII `filename`
 * fallback (RFC 6266).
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

        $response = Excel::download($this->handle($actor, $merchant), ProductImportTemplate::FILE_NAME);

        return $response->setContentDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, ProductImportTemplate::FILE_NAME, ProductImportTemplate::ASCII_FILE_NAME);
    }
}
