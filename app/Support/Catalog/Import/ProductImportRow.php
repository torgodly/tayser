<?php

declare(strict_types=1);

namespace App\Support\Catalog\Import;

use App\Data\Catalog\ProductDetails;
use App\Enums\Plans\PlanDuration;
use App\Models\Category;
use App\Models\Merchant;
use App\Support\Catalog\CatalogRules;
use App\Support\Money\Lyd;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use LogicException;

/**
 * One row of an import file, validated: either the product details and branch quantity it
 * stands for, or the issues saying what is wrong and how to fix it.
 */
final readonly class ProductImportRow
{
    /**
     * @param  array<string, string>  $cells
     * @param  list<ProductImportIssue>  $issues
     */
    private function __construct(
        public int $number,
        public array $cells,
        public ?ProductDetails $details,
        public int $quantity,
        public array $issues,
    ) {}

    /**
     * @param  array<string, mixed>  $raw
     * @param  Collection<string, Category>  $categories  active categories keyed by lower-cased Arabic and English name
     */
    public static function parse(int $number, array $raw, Merchant $merchant, Collection $categories): self
    {
        $cells = [];

        foreach (ProductImportColumns::ALL as $column) {
            $cells[$column] = ProductImportColumns::text($raw[$column] ?? null);
        }

        $lookup = [...$cells, ProductImportColumns::CATEGORY => mb_strtolower($cells[ProductImportColumns::CATEGORY])];
        // The sign is left to gt:0, so «-5» is reported as a negative price rather than a malformed one.
        $amount = ['nullable', 'numeric', 'gt:0', 'regex:/^-?\d{1,9}(\.\d{1,3})?$/'];

        $validator = Validator::make($lookup, [
            ProductImportColumns::NAME => ['required', 'string', 'min:2', 'max:160'],
            ProductImportColumns::SKU => ['nullable', 'string', 'max:64'],
            ProductImportColumns::CATEGORY => ['required', 'string', Rule::in($categories->keys()->all())],
            ProductImportColumns::INSTALLMENT_PRICE => [...$amount, 'required_without:'.ProductImportColumns::CASH_PRICE],
            ProductImportColumns::CASH_PRICE => $amount,
            ProductImportColumns::QUANTITY => ['required', 'integer', 'min:0', 'max:100000'],
            ProductImportColumns::PLAN_MONTHS => ['nullable', 'regex:/^\s*(3|6|12)(\s*,\s*(3|6|12))*\s*$/'],
            ProductImportColumns::DESCRIPTION => ['nullable', 'string', 'max:5000'],
            ProductImportColumns::BRAND => ['nullable', 'string', 'max:'.CatalogRules::BRAND_MAX],
            ProductImportColumns::WARRANTY_MONTHS => ['nullable', 'integer', 'min:0', 'max:'.CatalogRules::WARRANTY_MAX_MONTHS],
        ], [], array_combine(ProductImportColumns::ALL, array_map(fn (string $column): string => (string) __("catalog.import.columns.{$column}"), ProductImportColumns::ALL)));

        if ($validator->fails()) {
            return new self($number, $cells, null, 0, ProductImportIssue::fromValidator($validator));
        }

        return new self($number, $cells, self::details($lookup, $merchant, $categories), (int) $cells[ProductImportColumns::QUANTITY], []);
    }

    public function isValid(): bool
    {
        return $this->issues === [] && $this->details !== null;
    }

    /**
     * @param  array<string, string>  $cells
     * @param  Collection<string, Category>  $categories
     */
    private static function details(array $cells, Merchant $merchant, Collection $categories): ProductDetails
    {
        $months = $cells[ProductImportColumns::PLAN_MONTHS] === ''
            ? $merchant->offeredPlanDurations()
            : array_map(
                fn (int $month): PlanDuration => PlanDuration::from($month),
                array_values(array_unique(array_map(intval(...), explode(',', $cells[ProductImportColumns::PLAN_MONTHS])))),
            );
        $price = fn (string $column): ?Lyd => $cells[$column] === '' ? null : Lyd::of($cells[$column]);

        return new ProductDetails(
            category: $categories->get($cells[ProductImportColumns::CATEGORY]) ?? throw new LogicException('Validated categories exist.'),
            name: $cells[ProductImportColumns::NAME],
            merchantInstallmentPrice: $price(ProductImportColumns::INSTALLMENT_PRICE),
            merchantCashPrice: $price(ProductImportColumns::CASH_PRICE),
            allowedPlanMonths: $months,
            sku: $cells[ProductImportColumns::SKU] === '' ? null : $cells[ProductImportColumns::SKU],
            description: $cells[ProductImportColumns::DESCRIPTION] === '' ? null : $cells[ProductImportColumns::DESCRIPTION],
            brand: $cells[ProductImportColumns::BRAND] === '' ? null : $cells[ProductImportColumns::BRAND],
            warrantyMonths: $cells[ProductImportColumns::WARRANTY_MONTHS] === '' ? null : (int) $cells[ProductImportColumns::WARRANTY_MONTHS],
        );
    }
}
