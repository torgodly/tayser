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
use App\States\Catalog\ProductStatus\Published;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Publishes a draft, or restores an archived product (MW-2.0 «مؤرشف»), once every publishing
 * condition of the pre-publish review holds. No Tayser approval (rules R2.2); a product Tayser
 * hid stays hidden until Tayser restores it.
 */
class PublishProduct
{
    use AsAction;

    public function handle(User $actor, Product $product): Product
    {
        $review = ReviewProductPublication::run($actor, $product);

        if (! $product->status->canTransitionTo(Published::class)) {
            throw new CatalogRefusal(CatalogRefusalReason::TransitionNotAllowed);
        }

        if (! $review->isReady()) {
            throw new CatalogRefusal(CatalogRefusalReason::NotPublishable, ['conditions' => $review->unmetConditions()]);
        }

        Gate::forUser($actor)->authorize('update', $product);

        return DB::transaction(function () use ($actor, $product): Product {
            $before = $product->status->getValue();
            $product->forceFill(['published_at' => now(), 'archived_at' => null, 'last_edited_at' => now()]);
            $product->lastEditedBy()->associate($actor);
            $product->status->transitionTo(Published::class);

            RecordAuditEntry::run(new AuditRecord(
                event: AuditEvent::ProductPublished,
                actor: $actor,
                organization: $product->merchant,
                subject: $product,
                before: ['status' => $before],
                after: ['status' => Published::$name],
            ));

            RefreshBundlesOfProduct::run($product);

            return $product;
        });
    }

    /**
     * «انشر المنتج» from the pre-publish review, or «استعادة» of an archived product.
     */
    public function asController(ActionRequest $request, Product $product): RedirectResponse
    {
        $this->handle(PortalContext::staff($request), $product);

        return to_route('merchant.products', array_filter(['tab' => $request->string('tab')->toString()]))->with('status', 'product_published');
    }
}
