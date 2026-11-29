<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Data\Catalog\VariantDetails;
use App\Http\Portals\PortalContext;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Support\Catalog\ProductFormInput;
use App\Support\Catalog\ProductVariants;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * «الخيارات والمخزون» (MW-2.1): adds a variant for every new combination of the chosen options
 * (colour, capacity) at the product's price, and saves the specs. Existing variants stay: orders
 * and stock refer to them.
 */
class SaveProductOptions
{
    use AsAction;

    /**
     * @param  list<VariantDetails>  $combinations
     * @param  array<int, mixed>|null  $specs  list of {label, value}; null keeps the specs
     */
    public function handle(User $actor, Product $product, array $combinations, ?array $specs): int
    {
        Gate::forUser($actor)->authorize('update', $product);

        return DB::transaction(function () use ($actor, $product, $combinations, $specs): int {
            $existing = $product->variants()->get();
            $plain = $existing->count() === 1 && $existing->first()?->options === [] ? $existing->first() : null;
            $added = 0;

            foreach ($combinations as $combination) {
                if ($existing->contains(fn (ProductVariant $variant): bool => self::sameOptions($variant->options, $combination->options))) {
                    continue;
                }

                // The first combination names the product's plain variant instead of adding a second one.
                SaveProductVariant::run($actor, $product, new VariantDetails($combination->options, position: $existing->count() + $added), $plain);
                $plain = null;
                $added++;
            }

            if ($specs !== null) {
                UpdateProduct::run($actor, $product->refresh(), ProductFormInput::details($product->merchant, ['specs' => $specs], $product));
            }

            return $added;
        });
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'options' => ['present', 'array', 'max:2'],
            'options.*.name' => ['required', 'string', 'max:30'],
            'options.*.values' => ['required', 'array', 'min:1', 'max:8'],
            'options.*.values.*' => ['required', 'string', 'max:40'],
            'specs' => ['sometimes', 'array', 'max:30'],
            'specs.*.label' => ['required', 'string', 'max:60'],
            'specs.*.value' => ['required', 'string', 'max:200'],
        ];
    }

    public function asController(ActionRequest $request, Product $product): RedirectResponse
    {
        $specs = $request->validated('specs');

        $this->handle(PortalContext::staff($request), $product, ProductVariants::combinations((array) $request->validated('options')), is_array($specs) ? $specs : null);

        return back()->with('status', 'options_saved');
    }

    /**
     * @param  array<string, string>  $a
     * @param  array<string, string>  $b
     */
    private static function sameOptions(array $a, array $b): bool
    {
        ksort($a);
        ksort($b);

        return $a === $b;
    }
}
