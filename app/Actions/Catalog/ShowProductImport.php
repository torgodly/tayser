<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Http\Portals\PortalContext;
use App\Models\ProductImport;
use App\Models\User;
use App\Support\Catalog\ProductImportPresenter;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * «استيراد منتجات» (MW-2.3): one Excel import on its own page, opened from its notification or the
 * result window: its steps, the row totals and the rows with errors and their reasons. Another
 * store's or branch's import is not found.
 */
class ShowProductImport
{
    use AsAction;

    /**
     * @return array<string, mixed>
     */
    public function handle(User $actor, ProductImport $import): array
    {
        Gate::forUser($actor)->authorize('view', $import);

        return ProductImportPresenter::details($import);
    }

    public function asController(ActionRequest $request, ProductImport $import): Response
    {
        [$actor, $merchant] = PortalContext::merchantStaff($request);
        abort_unless($import->merchant_id === $merchant->id, 404);

        return Inertia::render('merchant/product-import', [
            'import' => $this->handle($actor, $import),
        ]);
    }
}
