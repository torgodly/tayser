<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Exceptions\Catalog\CatalogRefusal;
use App\Http\Portals\PortalContext;
use App\Models\Merchant;
use App\Models\Product;
use App\Models\User;
use App\States\Catalog\ProductStatus\Draft;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * «نشر» on the selected drafts (MW-2.0 «مسودات», after an Excel import, MW-2.3): imported products
 * stay drafts because they have no image yet, so this publishes, one by one, each selected draft
 * that has an image and meets the other publishing conditions (PublishProduct). The rest stay
 * drafts and are counted as skipped; one refusal never stops the others.
 */
class PublishDraftProducts
{
    use AsAction;

    /**
     * @param  list<string>  $publicIds
     * @return array{published: int, skipped: int}
     */
    public function handle(User $actor, Merchant $merchant, array $publicIds): array
    {
        Gate::forUser($actor)->authorize('create', [Product::class, $merchant]);

        $drafts = $merchant->products()->whereIn('public_id', $publicIds)->whereState('status', Draft::class)
            ->with(['merchant', 'category', 'variants', 'media'])->get();
        $published = $drafts->filter(fn (Product $product): bool => $product->getMedia(Product::IMAGES)->isNotEmpty() && $this->publish($actor, $product))->count();

        return ['published' => $published, 'skipped' => count($publicIds) - $published];
    }

    private function publish(User $actor, Product $product): bool
    {
        try {
            PublishProduct::run($actor, $product);
        } catch (CatalogRefusal) {
            return false; // still missing a condition: it stays a draft for the merchant to complete
        }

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
        ];
    }

    public function asController(ActionRequest $request): RedirectResponse
    {
        [$actor, $merchant] = PortalContext::merchantStaff($request);
        /** @var list<string> $publicIds */
        $publicIds = array_values(array_unique(array_map(strval(...), (array) $request->validated('products'))));
        $result = $this->handle($actor, $merchant, $publicIds);

        return back()->with('status', 'drafts_published')->with('published', $result);
    }
}
