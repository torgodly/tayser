<?php

declare(strict_types=1);

namespace App\Support\Catalog;

use App\Data\Catalog\BundleDetails;
use App\Models\Bundle;
use App\Models\Merchant;
use App\Models\Product;
use App\Support\Money\Lyd;

/**
 * The MW-2.4 bundle form («باقة جديدة», «تعديل باقة») turned into BundleDetails: a name, 2–5 of the
 * store's products (another store's product is not found), the merchant's price in dinars and the
 * plan lengths the store offers.
 */
final class BundleFormInput
{
    /**
     * @return array<string, list<mixed>>
     */
    public static function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'products' => ['required', 'array', 'min:'.Bundle::MIN_ITEMS, 'max:'.Bundle::MAX_ITEMS],
            'products.*' => ['required', 'string', 'distinct'],
            'price' => ['required', 'decimal:0,3', 'gt:0', 'max:10000000'],
            'active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Arabic-first wording for the product count («اختر منتجين على الأقل للباقة.») instead of the generic array rule.
     *
     * @return array<string, string>
     */
    public static function messages(): array
    {
        $min = (string) __('catalog.bundle_form.products_min');

        return [
            'products.required' => $min,
            'products.min' => $min,
            'products.max' => (string) __('catalog.bundle_form.products_max'),
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public static function details(Merchant $merchant, array $input): BundleDetails
    {
        $publicIds = array_values(array_filter((array) ($input['products'] ?? []), is_string(...)));
        $products = $merchant->products()->with('category')->whereIn('public_id', $publicIds)->get()->keyBy('public_id');

        return new BundleDetails(
            name: (string) ($input['name'] ?? ''),
            products: array_map(fn (string $publicId): Product => $products->get($publicId) ?? abort(404), $publicIds),
            merchantInstallmentPrice: Lyd::of((string) ($input['price'] ?? '0')),
            planMonths: $merchant->offeredPlanDurations(),
        );
    }
}
