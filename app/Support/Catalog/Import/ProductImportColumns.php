<?php

declare(strict_types=1);

namespace App\Support\Catalog\Import;

/**
 * The columns of the product import template (MW-2.3), in order. A file whose heading row lacks
 * a required column is refused whole («أعمدته تغيّرت»); the optional brand and warranty columns
 * may be missing from older files.
 */
final class ProductImportColumns
{
    public const string NAME = 'name';

    public const string SKU = 'sku';

    public const string CATEGORY = 'category';

    public const string INSTALLMENT_PRICE = 'installment_price';

    public const string CASH_PRICE = 'cash_price';

    public const string QUANTITY = 'quantity';

    public const string PLAN_MONTHS = 'plan_months';

    public const string DESCRIPTION = 'description';

    public const string BRAND = 'brand';

    public const string WARRANTY_MONTHS = 'warranty_months';

    /** @var list<string> */
    public const array ALL = [
        self::NAME, self::SKU, self::CATEGORY, self::INSTALLMENT_PRICE, self::CASH_PRICE, self::QUANTITY, self::PLAN_MONTHS,
        self::DESCRIPTION, self::BRAND, self::WARRANTY_MONTHS,
    ];

    /** @var list<string> */
    public const array REQUIRED = [self::NAME, self::CATEGORY, self::INSTALLMENT_PRICE, self::CASH_PRICE, self::QUANTITY];

    /**
     * A spreadsheet cell as text: numbers arrive as int or float and are written out exactly,
     * never kept as floats.
     */
    public static function text(mixed $cell): string
    {
        return match (true) {
            is_int($cell) => (string) $cell,
            is_float($cell) => rtrim(rtrim(sprintf('%.3F', $cell), '0'), '.'),
            is_string($cell) => trim($cell),
            default => '',
        };
    }
}
