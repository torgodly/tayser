<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Data\Catalog\VariantDetails;
use App\Enums\Catalog\CatalogRefusalReason;
use App\Exceptions\Catalog\CatalogRefusal;
use App\Http\Portals\PortalContext;
use App\Models\Branch;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Support\Catalog\PriceConfirmation;
use App\Support\Catalog\ProductGuard;
use App\Support\Money\Lyd;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * «تعديل سريع» (MW-2.0): each variant's price and its quantity at one branch, without leaving the
 * table. The price is the merchant's installment price (the cash price in a cash-only category);
 * a change of more than 30% comes back for confirmation, as on the full edit.
 */
class QuickEditProduct
{
    use AsAction;

    /**
     * @param  list<array{variant: ProductVariant, price: Lyd|null, quantity: int|null}>  $lines
     */
    public function handle(User $actor, Product $product, ?Branch $branch, array $lines, bool $confirmLargePriceChange): void
    {
        Gate::forUser($actor)->authorize('update', $product);
        $cashOnly = ! $product->category->installments_allowed;

        DB::transaction(function () use ($actor, $product, $branch, $lines, $confirmLargePriceChange, $cashOnly): void {
            foreach ($lines as $line) {
                $variant = $line['variant'];
                $current = $cashOnly ? $variant->merchantCashPrice() : $variant->merchantInstallmentPrice();

                if ($line['price'] !== null && ($current === null || ! $current->equals($line['price']))) {
                    if (! $confirmLargePriceChange && ProductGuard::isLargeChange($current, $line['price'])) {
                        throw new CatalogRefusal(CatalogRefusalReason::LargePriceChange);
                    }

                    SaveProductVariant::run($actor, $product, new VariantDetails(
                        options: $variant->options,
                        sku: $variant->sku,
                        merchantInstallmentPrice: $cashOnly ? $variant->merchantInstallmentPrice() : $line['price'],
                        merchantCashPrice: $cashOnly ? $line['price'] : $variant->merchantCashPrice(),
                        position: $variant->position,
                    ), $variant);
                }

                if ($branch !== null && $line['quantity'] !== null) {
                    SetBranchStock::run($actor, $variant, $branch, $line['quantity']);
                }
            }
        });
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'branch' => ['nullable', 'string'],
            'variants' => ['required', 'array', 'min:1', 'max:50'],
            'variants.*.public_id' => ['required', 'string'],
            'variants.*.price' => ['nullable', 'decimal:0,3', 'gt:0', 'max:10000000'],
            'variants.*.quantity' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'confirm_large_price_change' => ['sometimes', 'boolean'],
        ];
    }

    public function asController(ActionRequest $request, Product $product): RedirectResponse
    {
        [$actor] = PortalContext::merchantStaff($request);
        $branchId = $actor->branch_id === null ? $request->validated('branch') : null;
        $branch = $actor->branch ?? (is_string($branchId) ? $product->merchant->branches()->where('public_id', $branchId)->firstOrFail() : null);
        $lines = array_values(array_map(fn (array $line): array => [
            'variant' => $product->variants()->where('public_id', $line['public_id'])->firstOrFail(),
            'price' => is_numeric($line['price'] ?? null) ? Lyd::of((string) $line['price']) : null,
            'quantity' => is_int($line['quantity'] ?? null) || is_numeric($line['quantity'] ?? null) ? (int) $line['quantity'] : null,
        ], (array) $request->validated('variants')));

        PriceConfirmation::ask(fn () => $this->handle($actor, $product, $branch, $lines, $request->boolean('confirm_large_price_change')));

        return back()->with('status', 'quick_saved');
    }
}
