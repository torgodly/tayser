<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Enums\Catalog\CatalogRefusalReason;
use App\Enums\Governance\AuditEvent;
use App\Exceptions\Catalog\CatalogRefusal;
use App\Http\Portals\PortalContext;
use App\Models\Product;
use App\Models\User;
use App\States\Catalog\ProductStatus\Draft;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * «استعادة» on an archived row (MW-2.0 «مؤرشف»: «تُستعاد من السطر»): the product comes back as a
 * draft with its prices, stock and images, so the merchant can complete it (an image, a price) and
 * publish it through the usual pre-publish review. Publishing an archived product directly
 * (PublishProduct) stays possible when it already meets the conditions. Audited.
 */
class RestoreProduct
{
    use AsAction;

    public function handle(User $actor, Product $product): Product
    {
        Gate::forUser($actor)->authorize('update', $product);

        if (! $product->status->canTransitionTo(Draft::class)) {
            throw new CatalogRefusal(CatalogRefusalReason::TransitionNotAllowed);
        }

        return DB::transaction(function () use ($actor, $product): Product {
            $product = Product::query()->with('merchant')->lockForUpdate()->findOrFail($product->id);
            $before = $product->status->getValue();
            $product->forceFill(['archived_at' => null, 'last_edited_at' => now()]);
            $product->lastEditedBy()->associate($actor);
            $product->status->transitionTo(Draft::class);

            RecordAuditEntry::run(new AuditRecord(
                event: AuditEvent::ProductRestored,
                actor: $actor,
                organization: $product->merchant,
                subject: $product,
                before: ['status' => $before],
                after: ['status' => Draft::$name],
            ));

            return $product;
        });
    }

    public function asController(ActionRequest $request, Product $product): RedirectResponse
    {
        $this->handle(PortalContext::staff($request), $product);

        return back()->with('status', 'product_restored');
    }
}
