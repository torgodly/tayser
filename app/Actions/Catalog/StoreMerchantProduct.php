<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Data\Catalog\ProductDetails;
use App\Data\Catalog\VariantDetails;
use App\Http\Portals\PortalContext;
use App\Models\Merchant;
use App\Models\Product;
use App\Models\User;
use App\Support\Catalog\ProductFormInput;
use App\Support\Catalog\ProductVariants;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * «منتج جديد» (MW-2.2): creates the product as a draft with its images, options and the quantity at
 * each branch, in one transaction. «نشر المنتج» then opens the pre-publish review; «حفظ كمسودة»
 * keeps the draft.
 */
class StoreMerchantProduct
{
    use AsAction;

    /**
     * @param  list<UploadedFile>  $images
     * @param  list<VariantDetails>  $variants
     * @param  array<string, int>  $quantities  branch public id → quantity (single-variant products)
     */
    public function handle(User $actor, Merchant $merchant, ProductDetails $details, array $images, array $variants, array $quantities): Product
    {
        return DB::transaction(function () use ($actor, $merchant, $details, $images, $variants, $quantities): Product {
            $product = CreateProduct::run($actor, $merchant, $details, $variants);

            foreach ($images as $image) {
                AddProductImage::run($actor, $product, $image);
            }

            if ($variants === []) {
                $variant = $product->variants()->sole();

                foreach ($quantities as $branchId => $quantity) {
                    SetBranchStock::run($actor, $variant, $merchant->branches()->where('public_id', $branchId)->firstOrFail(), $quantity);
                }
            }

            return $product;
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
            ...ProductFormInput::rules(),
            'images' => ['sometimes', 'array', 'max:8'],
            'images.*' => ['file'],
            'options' => ['sometimes', 'array', 'max:2'],
            'options.*.name' => ['required', 'string', 'max:30'],
            'options.*.values' => ['required', 'array', 'min:1', 'max:8'],
            'options.*.values.*' => ['required', 'string', 'max:40'],
            'stock' => ['sometimes', 'array'],
            'stock.*.branch' => ['required', 'string'],
            'stock.*.quantity' => ['required', 'integer', 'min:0', 'max:100000'],
            'publish' => ['sometimes', 'boolean'],
        ];
    }

    public function asController(ActionRequest $request): RedirectResponse
    {
        [$actor, $merchant] = PortalContext::merchantStaff($request);
        $validated = $request->validated();
        $images = array_values(array_filter((array) $request->file('images', []), fn (mixed $file): bool => $file instanceof UploadedFile));
        $quantities = [];

        foreach ((array) ($validated['stock'] ?? []) as $row) {
            $quantities[(string) $row['branch']] = (int) $row['quantity'];
        }

        $product = $this->handle($actor, $merchant, ProductFormInput::details($merchant, $validated), $images, ProductVariants::combinations((array) ($validated['options'] ?? [])), $quantities);

        return $request->boolean('publish')
            ? to_route('merchant.products', ['review' => $product->public_id])
            : to_route('merchant.products', ['tab' => 'drafts'])->with('status', 'product_saved');
    }
}
