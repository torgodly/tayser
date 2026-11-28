<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Enums\Catalog\CatalogRefusalReason;
use App\Exceptions\Catalog\CatalogRefusal;
use App\Models\Contracts\Shopper;
use App\Models\Product;
use App\Models\ProductQuestion;
use App\Settings\PlatformSettings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * A customer asks a question about a product they can see (MW-10.2). Only an abbreviated name
 * is stored for display, never the customer's full name.
 */
class AskProductQuestion
{
    use AsAction;

    public function __construct(private readonly PlatformSettings $settings) {}

    public function handle(Shopper&Model $asker, Product $product, string $question): ProductQuestion
    {
        Validator::make(['question' => $question], ['question' => ['required', 'string', 'min:5', 'max:500']])->validate();

        $visible = Product::query()->whereKey($product->id)->visibleToCustomers($this->settings->cash_purchase_mode)->exists();

        if (! $visible) {
            throw new CatalogRefusal(CatalogRefusalReason::ProductNotVisible);
        }

        $entry = new ProductQuestion([
            'asker_display_name' => mb_substr($asker->shopperDisplayName(), 0, 60),
            'question' => trim($question),
        ]);
        $entry->product()->associate($product);
        $entry->asker()->associate($asker)->save();

        return $entry;
    }
}
