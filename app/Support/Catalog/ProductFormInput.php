<?php

declare(strict_types=1);

namespace App\Support\Catalog;

use App\Data\Catalog\ProductDetails;
use App\Enums\Plans\PlanDuration;
use App\Models\Category;
use App\Models\Merchant;
use App\Models\Product;
use App\Support\Money\Lyd;
use Illuminate\Validation\Rule;

/**
 * The MW-2.1 / MW-2.2 product form as the panels send it, turned into ProductDetails. Amounts are
 * typed in dinars («3,450.00»); the brand and the warranty (in months) are their own fields.
 * Fields a panel does not send keep the product's current value.
 */
final class ProductFormInput
{
    private const string MONEY = 'decimal:0,3';

    /**
     * @return array<string, list<mixed>>
     */
    public static function rules(bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required';

        return [
            'category' => [$required, 'string', Rule::exists('categories', 'public_id')->where('is_active', true)],
            'name' => [$required, 'string', 'max:160'],
            'sku' => ['sometimes', 'nullable', 'string', 'max:64'],
            'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'specs' => ['sometimes', 'nullable', 'array', 'max:30'],
            'specs.*.label' => ['required', 'string', 'max:60'],
            'specs.*.value' => ['required', 'string', 'max:200'],
            'price' => ['sometimes', 'nullable', self::MONEY, 'gt:0', 'max:10000000'],
            'cash_price' => ['sometimes', 'nullable', self::MONEY, 'gt:0', 'max:10000000'],
            'compare_at' => ['sometimes', 'nullable', self::MONEY, 'gt:0', 'max:10000000'],
            'cost' => ['sometimes', 'nullable', self::MONEY, 'gte:0', 'max:10000000'],
            'delivery_fee' => ['sometimes', 'nullable', self::MONEY, 'gte:0', 'max:100000'],
            'brand' => ['sometimes', 'nullable', 'string', 'max:'.CatalogRules::BRAND_MAX],
            'warranty_months' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:'.CatalogRules::WARRANTY_MAX_MONTHS],
            'plan_months' => ['sometimes', 'array'],
            'plan_months.*' => ['integer', Rule::enum(PlanDuration::class)],
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public static function details(Merchant $merchant, array $input, ?Product $current = null): ProductDetails
    {
        $text = fn (string $key, ?string $fallback): ?string => array_key_exists($key, $input) ? (is_string($input[$key]) ? $input[$key] : null) : $fallback;
        $categoryId = $input['category'] ?? null;
        $category = is_string($categoryId) ? Category::query()->where('public_id', $categoryId)->firstOrFail() : $current?->category;

        return new ProductDetails(
            category: $category ?? throw new \LogicException('A product needs a category.'),
            name: (string) $text('name', $current?->name),
            merchantInstallmentPrice: self::money($input, 'price', $current?->merchantInstallmentPrice()),
            merchantCashPrice: self::money($input, 'cash_price', $current?->merchantCashPrice()),
            allowedPlanMonths: self::months($merchant, $input, $current),
            sku: $text('sku', $current?->sku),
            description: $text('description', $current?->description),
            specs: self::specs($input, $current),
            compareAtPrice: self::money($input, 'compare_at', $current?->compare_at_amount === null ? null : Lyd::ofDirham($current->compare_at_amount)),
            costPrice: self::money($input, 'cost', $current?->cost_amount === null ? null : Lyd::ofDirham($current->cost_amount)),
            deliveryFee: self::money($input, 'delivery_fee', $current?->delivery_fee_amount === null ? null : Lyd::ofDirham($current->delivery_fee_amount)),
            brand: $text('brand', $current?->brand),
            warrantyMonths: array_key_exists('warranty_months', $input)
                ? (is_numeric($input['warranty_months']) ? (int) $input['warranty_months'] : null)
                : $current?->warranty_months,
        );
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private static function money(array $input, string $key, ?Lyd $fallback): ?Lyd
    {
        if (! array_key_exists($key, $input)) {
            return $fallback;
        }

        return is_numeric($input[$key]) ? Lyd::of((string) $input[$key]) : null;
    }

    /**
     * The plan lengths the product allows; a new product allows every length the store offers.
     *
     * @param  array<string, mixed>  $input
     * @return list<PlanDuration>
     */
    private static function months(Merchant $merchant, array $input, ?Product $current): array
    {
        if (! is_array($input['plan_months'] ?? null)) {
            return $current?->allowedPlanDurations() ?? $merchant->offeredPlanDurations();
        }

        return array_values(array_map(fn (mixed $months): PlanDuration => PlanDuration::from((int) $months), $input['plan_months']));
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, string>|null
     */
    private static function specs(array $input, ?Product $current): ?array
    {
        if (! array_key_exists('specs', $input)) {
            return $current?->specs;
        }

        $specs = [];

        foreach (is_array($input['specs']) ? $input['specs'] : [] as $spec) {
            if (is_array($spec) && is_string($spec['label'] ?? null) && is_string($spec['value'] ?? null)) {
                $specs[trim($spec['label'])] = trim($spec['value']);
            }
        }

        return $specs === [] ? null : $specs;
    }
}
