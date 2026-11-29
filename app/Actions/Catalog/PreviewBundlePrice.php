<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Data\Catalog\PricingTerms;
use App\Enums\Identity\Permissions\MerchantPermission;
use App\Http\Portals\PortalContext;
use App\Models\Bundle;
use App\Models\Category;
use App\Models\Merchant;
use App\Models\Product;
use App\Models\User;
use App\Settings\PlatformSettings;
use App\Support\Catalog\CustomerPricing;
use App\Support\Catalog\ProductEditorPresenter;
use App\Support\Money\Lyd;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * «يراها الزبون … · وفّر …» while the merchant builds a bundle (MW-2.4): the customer's bundle price
 * and plan, and how much less it is than buying each product on installments. JSON, for the live
 * preview; never the rate.
 */
class PreviewBundlePrice
{
    use AsAction;

    public function __construct(private readonly PlatformSettings $settings) {}

    /**
     * @param  list<Product>  $products  with category loaded
     * @return array<string, mixed>
     */
    public function handle(User $actor, Merchant $merchant, array $products, Lyd $price): array
    {
        Gate::forUser($actor)->authorize('create', [Bundle::class, $merchant]);
        $mode = $this->settings->cash_purchase_mode;
        $months = $merchant->offeredPlanDurations();
        $categories = array_map(fn (Product $product): Category => $product->category, $products);
        $bundle = CustomerPricing::quote(PricingTerms::forPrices($merchant, $categories, $price, null, $months, $mode));
        $separately = array_filter(array_map(fn (Product $product): ?Lyd => CustomerPricing::quote(
            PricingTerms::forPrices($merchant, [$product->category], $product->merchantInstallmentPrice(), null, $months, $mode),
        )->installmentPrice, $products));
        $saving = $bundle->installmentPrice === null || count($separately) !== count($products) ? null
            : Lyd::sum(...$separately)->minus($bundle->installmentPrice);

        return [
            ...ProductEditorPresenter::quote($bundle),
            'saving' => $saving === null || $saving->isNegative() || $saving->isZero() ? null : $saving->dirham(),
        ];
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'products' => ['required', 'array', 'min:1', 'max:'.Bundle::MAX_ITEMS],
            'products.*' => ['required', 'string'],
            'price' => ['required', 'decimal:0,3', 'gt:0', 'max:10000000'],
        ];
    }

    public function authorize(ActionRequest $request): bool
    {
        $user = $request->user();

        return $user instanceof User && $user->hasPermissionTo(MerchantPermission::ProductsManage);
    }

    public function asController(ActionRequest $request): JsonResponse
    {
        [$actor, $merchant] = PortalContext::merchantStaff($request);
        $products = $merchant->products()->with('category')->whereIn('public_id', (array) $request->validated('products'))->get();

        return response()->json($this->handle($actor, $merchant, array_values($products->all()), Lyd::of((string) $request->validated('price'))));
    }
}
