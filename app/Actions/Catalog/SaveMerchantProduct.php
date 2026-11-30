<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Data\Catalog\ProductDetails;
use App\Http\Portals\PortalContext;
use App\Models\Product;
use App\Models\User;
use App\Support\Catalog\PriceConfirmation;
use App\Support\Catalog\ProductFormInput;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Saves the MW-2.1 panels: «تعديل منتج» (name, category, price and each branch's quantity and
 * availability), «أسعار إضافية» (cash, compare-at, cost, delivery and plan lengths) and the specs of
 * «الخيارات والمخزون». A price change of more than 30% comes back for confirmation (MW-2.0 «تنبيه
 * سعر»); the new price is for new orders only.
 */
class SaveMerchantProduct
{
    use AsAction;

    /**
     * @param  list<array{variant: string, branch: string, quantity: int, is_available: bool}>  $stock
     */
    public function handle(User $actor, Product $product, ProductDetails $details, array $stock, bool $confirmLargePriceChange): Product
    {
        return DB::transaction(function () use ($actor, $product, $details, $stock, $confirmLargePriceChange): Product {
            $saved = UpdateProduct::run($actor, $product, $details, $confirmLargePriceChange);

            foreach ($stock as $row) {
                SetBranchStock::run(
                    $actor,
                    $product->variants()->where('public_id', $row['variant'])->firstOrFail(),
                    $product->merchant->branches()->where('public_id', $row['branch'])->firstOrFail(),
                    $row['quantity'],
                    $row['is_available'],
                );
            }

            return $saved;
        });
    }

    /**
     * The product's category, not the onboarding «نوع النشاط» the shared attribute names.
     *
     * @return array<string, string>
     */
    public function getValidationAttributes(): array
    {
        return ['category' => (string) __('catalog.import.columns.category')];
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            ...ProductFormInput::rules(partial: true),
            'stock' => ['sometimes', 'array', 'max:200'],
            'stock.*.variant' => ['required', 'string'],
            'stock.*.branch' => ['required', 'string'],
            'stock.*.quantity' => ['required', 'integer', 'min:0', 'max:100000'],
            'stock.*.is_available' => ['required', 'boolean'],
            'confirm_large_price_change' => ['sometimes', 'boolean'],
        ];
    }

    public function asController(ActionRequest $request, Product $product): RedirectResponse
    {
        [$actor, $merchant] = PortalContext::merchantStaff($request);
        $before = [$product->merchant_installment_amount, $product->merchant_cash_amount];
        /** @var list<array{variant: string, branch: string, quantity: int, is_available: bool}> $stock */
        $stock = array_map(fn (array $row): array => [
            'variant' => (string) $row['variant'], 'branch' => (string) $row['branch'],
            'quantity' => (int) $row['quantity'], 'is_available' => (bool) $row['is_available'],
        ], (array) $request->validated('stock', []));

        $saved = PriceConfirmation::ask(fn (): Product => $this->handle($actor, $product, ProductFormInput::details($merchant, $request->validated(), $product), $stock, $request->boolean('confirm_large_price_change')));

        return back()->with('status', $before === [$saved->merchant_installment_amount, $saved->merchant_cash_amount] ? 'product_updated' : 'price_updated');
    }
}
