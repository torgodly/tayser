<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Data\Catalog\PublicationReview;
use App\Models\Product;
use App\Models\User;
use App\Settings\PlatformSettings;
use App\Support\Catalog\ProductGuard;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The pre-publish review (MW-2.2 «قبل النشر»): the publishing conditions and the customer price
 * and installments the product will show. A preview only; merchants publish without Tayser
 * approval (rules R2.2).
 */
class ReviewProductPublication
{
    use AsAction;

    public function __construct(private readonly PlatformSettings $settings) {}

    public function handle(User $actor, Product $product): PublicationReview
    {
        Gate::forUser($actor)->authorize('update', $product);

        $product->loadMissing(['merchant', 'category', 'variants', 'media']);
        $product->variants->each->setRelation('product', $product);

        return ProductGuard::review($product, $this->settings->cash_purchase_mode);
    }
}
