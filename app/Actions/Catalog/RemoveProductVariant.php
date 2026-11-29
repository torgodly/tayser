<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Enums\Catalog\CatalogRefusalReason;
use App\Enums\Catalog\StockMovementType;
use App\Enums\Governance\AuditEvent;
use App\Exceptions\Catalog\CatalogRefusal;
use App\Http\Portals\PortalContext;
use App\Models\BranchStock;
use App\Models\OrderItem;
use App\Models\OrderItemComponent;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\User;
use App\Support\Catalog\OpenOrders;
use App\Support\Catalog\StockLedger;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Removes a variant from «الخيارات والمخزون» (MW-2.1). It is refused for the product's last variant,
 * while any branch holds pieces of it reserved, or while it is on an open order (directly or inside
 * a bundle line). A variant that never moved stock and was never ordered is deleted with its branch
 * stock rows. One with history is archived instead: stock movements are append-only and orders keep
 * their snapshot's variant, so its branch stock is set to zero through the stock ledger (recorded as
 * movements) and switched off, and it leaves the product's variants. Audited. Returns `deleted`
 * or `archived`.
 */
class RemoveProductVariant
{
    use AsAction;

    public const string DELETED = 'deleted';

    public const string ARCHIVED = 'archived';

    public function handle(User $actor, Product $product, ProductVariant $variant): string
    {
        Gate::forUser($actor)->authorize('update', $product);

        if ($variant->product_id !== $product->id || $variant->isArchived()) {
            throw (new ModelNotFoundException)->setModel(ProductVariant::class, [$variant->id]);
        }

        $outcome = DB::transaction(function () use ($actor, $product, $variant): string {
            $variant = ProductVariant::query()->lockForUpdate()->findOrFail($variant->id)->setRelation('product', $product);
            $stocks = $variant->stocks()->with('branch')->orderBy('id')->lockForUpdate()->get();
            $this->ensureRemovable($product, $variant, $stocks->sum('reserved'));

            $outcome = $this->hasHistory($variant, $stocks) ? $this->archive($actor, $variant, $stocks) : $this->delete($variant, $stocks);
            $product->lastEditedBy()->associate($actor);
            $product->forceFill(['last_edited_at' => now()])->save();

            RecordAuditEntry::run(new AuditRecord(
                event: $outcome === self::DELETED ? AuditEvent::VariantRemoved : AuditEvent::VariantArchived,
                actor: $actor,
                organization: $product->merchant,
                subject: $product,
                before: ['variant' => $variant->public_id, 'options' => $variant->options],
            ));

            return $outcome;
        });

        RefreshBundlesOfProduct::run($product);

        return $outcome;
    }

    private function ensureRemovable(Product $product, ProductVariant $variant, int $reserved): void
    {
        if ($product->variants()->whereKeyNot($variant->id)->doesntExist()) {
            throw new CatalogRefusal(CatalogRefusalReason::LastVariant);
        }

        if ($reserved > 0) {
            throw new CatalogRefusal(CatalogRefusalReason::VariantHasReservations, ['reserved' => $reserved]);
        }

        if (OpenOrders::holdVariant($variant)) {
            throw new CatalogRefusal(CatalogRefusalReason::VariantOnOpenOrder);
        }
    }

    /**
     * @param  Collection<int, BranchStock>  $stocks
     */
    private function hasHistory(ProductVariant $variant, Collection $stocks): bool
    {
        return StockMovement::query()->whereIn('branch_stock_id', $stocks->modelKeys())->exists()
            || OrderItem::query()->whereBelongsTo($variant, 'variant')->exists()
            || OrderItemComponent::query()->whereBelongsTo($variant, 'variant')->exists();
    }

    /**
     * @param  iterable<BranchStock>  $stocks
     */
    private function archive(User $actor, ProductVariant $variant, iterable $stocks): string
    {
        foreach ($stocks as $stock) {
            StockLedger::move($variant, $stock->branch, StockMovementType::Adjust, 0, "variant_archived:{$variant->public_id}", function (BranchStock $row): int {
                $before = $row->available();
                $row->fill(['quantity' => 0, 'is_available' => false]);

                return $row->available() - $before;
            }, $actor);
        }

        $variant->forceFill(['archived_at' => now()])->save();

        return self::ARCHIVED;
    }

    /**
     * @param  iterable<BranchStock>  $stocks
     */
    private function delete(ProductVariant $variant, iterable $stocks): string
    {
        foreach ($stocks as $stock) {
            $stock->delete();
        }

        $variant->delete();

        return self::DELETED;
    }

    public function asController(ActionRequest $request, Product $product, ProductVariant $variant): RedirectResponse
    {
        $outcome = $this->handle(PortalContext::staff($request), $product, $variant);

        return back()->with('status', $outcome === self::DELETED ? 'variant_deleted' : 'variant_archived');
    }
}
