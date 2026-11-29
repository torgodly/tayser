<?php

declare(strict_types=1);

namespace App\Support\Catalog;

use App\Models\Category;
use App\Models\Product;

/**
 * Input rules shared by the Catalog actions' handle() and their future HTTP entry points, so a
 * page and a direct call validate the same way.
 */
final class CatalogRules
{
    public const int BRAND_MAX = 80;

    /** Ten years: the longest warranty a product may state (MW-2.2). */
    public const int WARRANTY_MAX_MONTHS = 120;

    /**
     * @return array<string, list<mixed>>
     */
    public static function categoryNames(?Category $ignore = null): array
    {
        $unique = fn (string $column): string => "unique:categories,{$column}".($ignore === null ? '' : ",{$ignore->id}");

        return [
            'name_ar' => ['required', 'string', 'min:2', 'max:80', $unique('name_ar')],
            'name_en' => ['required', 'string', 'min:2', 'max:80', $unique('name_en')],
        ];
    }

    /**
     * Product texts; names are unique per store because imports match products by name (MW-2.3).
     *
     * @return array<string, list<mixed>>
     */
    public static function productTexts(int $merchantId, ?Product $ignore = null): array
    {
        $unique = fn (string $column): string => "unique:products,{$column},".($ignore === null ? 'NULL' : $ignore->id).",id,merchant_id,{$merchantId}";

        return [
            'name' => ['required', 'string', 'min:2', 'max:160', $unique('name')],
            'sku' => ['nullable', 'string', 'max:64', $unique('sku')],
            'description' => ['nullable', 'string', 'max:5000'],
            'specs' => ['nullable', 'array', 'max:30'],
            'specs.*' => ['string', 'max:200'],
            'brand' => ['nullable', 'string', 'max:'.self::BRAND_MAX],
            'warranty_months' => ['nullable', 'integer', 'min:0', 'max:'.self::WARRANTY_MAX_MONTHS],
        ];
    }

    /**
     * An uploaded product or banner image: a real JPEG, PNG or WebP of at most 5 MB.
     *
     * @return array<string, list<mixed>>
     */
    public static function image(): array
    {
        return ['image' => ['required', 'file', 'image', 'mimetypes:'.implode(',', Product::IMAGE_MIME_TYPES), 'max:'.Product::IMAGE_MAX_KILOBYTES]];
    }

    /**
     * @return array<string, list<mixed>>
     */
    public static function reason(): array
    {
        return ['reason' => ['required', 'string', 'min:5', 'max:500']];
    }
}
