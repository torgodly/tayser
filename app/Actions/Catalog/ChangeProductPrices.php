<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Http\Portals\PortalContext;
use App\Models\Merchant;
use App\Models\Product;
use App\Models\User;
use App\Support\Catalog\PriceConfirmation;
use App\Support\Catalog\ProductFormInput;
use App\Support\Money\Lyd;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * «تعديل السعر» on the selected rows (MW-2.0 bulk action): moves both merchant prices of each
 * product by the same percentage, rounded to the dinar, in one transaction. A move of more than
 * 30% comes back for confirmation; new prices apply to new orders only.
 */
class ChangeProductPrices
{
    use AsAction;

    /**
     * @param  list<string>  $publicIds
     */
    public function handle(User $actor, Merchant $merchant, array $publicIds, int $percent, bool $confirmLargePriceChange): int
    {
        $products = $merchant->products()->with(['category', 'merchant'])->whereIn('public_id', $publicIds)->get();

        DB::transaction(function () use ($actor, $merchant, $products, $percent, $confirmLargePriceChange): void {
            foreach ($products as $product) {
                UpdateProduct::run($actor, $product, ProductFormInput::details($merchant, [
                    'price' => $this->moved($product->merchant_installment_amount, $percent),
                    'cash_price' => $this->moved($product->merchant_cash_amount, $percent),
                ], $product), $confirmLargePriceChange);
            }
        });

        return $products->count();
    }

    private function moved(?int $dirham, int $percent): ?string
    {
        if ($dirham === null) {
            return null;
        }

        $dinars = BigDecimal::of($dirham * (100 + $percent))->dividedBy(100 * 1000, 0, RoundingMode::HalfUp)->toInt();

        return Lyd::ofDirham(max(1, $dinars) * 1000)->toDecimalString();
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'products' => ['required', 'array', 'min:1', 'max:100'],
            'products.*' => ['required', 'string'],
            'percent' => ['required', 'integer', 'min:-90', 'max:300', 'not_in:0'],
            'confirm_large_price_change' => ['sometimes', 'boolean'],
        ];
    }

    public function asController(ActionRequest $request): RedirectResponse
    {
        [$actor, $merchant] = PortalContext::merchantStaff($request);
        /** @var list<string> $publicIds */
        $publicIds = array_values(array_map(strval(...), (array) $request->validated('products')));

        PriceConfirmation::ask(fn (): int => $this->handle($actor, $merchant, $publicIds, (int) $request->validated('percent'), $request->boolean('confirm_large_price_change')));

        return back()->with('status', 'prices_changed');
    }
}
