<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Enums\Catalog\CatalogRefusalReason;
use App\Enums\Catalog\ProductReportType;
use App\Exceptions\Catalog\CatalogRefusal;
use App\Models\Contracts\Shopper;
use App\Models\Product;
use App\Models\ProductReport;
use App\Settings\PlatformSettings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * A customer reports a product they can see (A-6.1 «بلاغ سعر…»). One open report per customer and
 * product: reporting again updates it instead of piling up.
 */
class ReportProduct
{
    use AsAction;

    public function __construct(private readonly PlatformSettings $settings) {}

    public function handle(Shopper&Model $reporter, Product $product, ProductReportType $type, ?string $note = null): ProductReport
    {
        Validator::make(['note' => $note], ['note' => ['nullable', 'string', 'max:500']])->validate();

        if (! Product::query()->whereKey($product->id)->visibleToCustomers($this->settings->cash_purchase_mode)->exists()) {
            throw new CatalogRefusal(CatalogRefusalReason::ProductNotVisible);
        }

        $report = $product->reports()->open()
            ->where('reporter_type', $reporter->getMorphClass())
            ->where('reporter_id', $reporter->getKey())
            ->first() ?? new ProductReport;

        $report->fill(['type' => $type, 'note' => $note === null ? null : trim($note)]);
        $report->product()->associate($product);
        $report->reporter()->associate($reporter)->save();

        return $report;
    }
}
