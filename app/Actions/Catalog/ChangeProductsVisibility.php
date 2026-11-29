<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Enums\Governance\AuditEvent;
use App\Http\Portals\PortalContext;
use App\Models\Merchant;
use App\Models\Product;
use App\Models\User;
use App\States\Catalog\ProductStatus\Archived;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The store's own «إخفاء» / «إظهار» on the selected rows (MW-2.0): a hidden product leaves the
 * customer catalogue at once without being archived, keeps its status, stock and prices, and comes
 * back with «إظهار». It is separate from Tayser's moderation hide (HideProduct), which the store
 * cannot lift. Open orders complete; bundles containing it stop and resume with it. Archived
 * products are skipped. Each change is audited.
 */
class ChangeProductsVisibility
{
    use AsAction;

    /**
     * @param  list<string>  $publicIds
     * @return int the number of products whose visibility changed
     */
    public function handle(User $actor, Merchant $merchant, array $publicIds, bool $hidden): int
    {
        Gate::forUser($actor)->authorize('create', [Product::class, $merchant]);
        $products = $merchant->products()->whereIn('public_id', $publicIds)->whereNotState('status', Archived::class)->get();
        $products->each(fn (Product $product) => Gate::forUser($actor)->authorize('update', $product));

        return DB::transaction(fn (): int => $products->filter(fn (Product $product): bool => $this->change($actor, $product, $hidden))->count());
    }

    private function change(User $actor, Product $product, bool $hidden): bool
    {
        $product = Product::query()->with('merchant')->lockForUpdate()->findOrFail($product->id);

        if ($product->isHiddenByMerchant() === $hidden) {
            return false;
        }

        $product->forceFill(['hidden_by_merchant_at' => $hidden ? now() : null, 'last_edited_at' => now()]);
        $product->lastEditedBy()->associate($actor)->save();

        RecordAuditEntry::run(new AuditRecord(
            event: $hidden ? AuditEvent::ProductStoreHidden : AuditEvent::ProductStoreShown,
            actor: $actor,
            organization: $product->merchant,
            subject: $product,
            before: ['hidden_by_store' => ! $hidden],
            after: ['hidden_by_store' => $hidden],
        ));

        RefreshBundlesOfProduct::run($product);

        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'products' => ['required', 'array', 'min:1', 'max:100'],
            'products.*' => ['required', 'string'],
            'hidden' => ['required', 'boolean'],
        ];
    }

    public function asController(ActionRequest $request): RedirectResponse
    {
        [$actor, $merchant] = PortalContext::merchantStaff($request);
        /** @var list<string> $publicIds */
        $publicIds = array_values(array_map(strval(...), (array) $request->validated('products')));
        $hidden = $request->boolean('hidden');
        $this->handle($actor, $merchant, $publicIds, $hidden);

        return back()->with('status', $hidden ? 'products_hidden' : 'products_shown');
    }
}
