<?php

declare(strict_types=1);

namespace App\Support\Replacements;

use App\Enums\Organizations\BranchStatus;
use App\Models\Branch;
use App\Models\BranchStock;
use App\Models\Product;
use App\Models\ReplacementRequest;
use App\Support\Orders\OrderPresenter;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * The merchant's view of replacement requests on «الاستبدال» (MW-5.0 – MW-5.4): allow-listed fields only, public ids
 * and the customer's shopper name with a masked phone (never the full name, phone or internal ids). The side panel adds
 * the defect, both sets of photos, the dates of each step, the plan that does not change, and the stock of the same
 * product at each active branch for the replacement.
 */
final class ReplacementPresenter
{
    /**
     * Needs customer, branch, order, item and variant.product.media loaded.
     *
     * @return array<string, mixed>
     */
    public static function row(ReplacementRequest $request): array
    {
        $product = $request->variant->product;

        return [
            'public_id' => $request->public_id,
            'reference' => $request->reference,
            'status' => $request->status->getValue(),
            'branch' => ['public_id' => $request->branch->public_id, 'name' => $request->branch->name],
            'order' => ['reference' => $request->order->reference, 'total_amount' => $request->order->total_amount, 'fulfilment' => $request->order->fulfilment->value],
            'product' => ['name' => $request->item->name, 'options' => $request->item->options, 'image' => self::image($product), 'noun' => $product->noun, 'grammatical_gender' => $product->grammatical_gender?->value],
            'customer' => [
                'name' => $request->customer->shopperDisplayName(),
                'first_name' => explode(' ', $request->customer->shopperDisplayName())[0],
                'phone' => OrderPresenter::maskedPhone($request->customer),
                'gender' => $request->customer->gender?->value,
            ],
            'defect_summary' => $request->defect_summary,
            'within_window' => $request->within_window,
            'goodwill' => $request->goodwill,
            'rejection_reason' => $request->rejection_reason?->value,
            'rejection_note' => $request->rejection_note,
            'arbitration_decision' => $request->arbitration_decision?->value,
            'respond_by' => $request->respond_by->toIso8601String(),
            'inspection_by' => $request->inspection_by?->toIso8601String(),
            'replace_by' => $request->replace_by?->toIso8601String(),
            'replaced_at' => $request->replaced_at?->toIso8601String(),
            'closed_at' => $request->closed_at?->toIso8601String(),
            'created_at' => $request->created_at->toIso8601String(),
        ];
    }

    /**
     * The side panel. Needs what `row` needs, plus merchant, media, replacementBranch and variant.product.category.
     *
     * @return array<string, mixed>
     */
    public static function panel(ReplacementRequest $request): array
    {
        return [
            ...self::row($request),
            ...ReplacementPanelFacts::of($request),
            'photos' => [
                'customer' => self::photos($request, ReplacementRequest::CUSTOMER_PHOTOS),
                'inspection' => self::photos($request, ReplacementRequest::INSPECTION_PHOTOS),
            ],
            'stock' => self::stock($request),
        ];
    }

    /**
     * The same product's pieces at each active branch, the request's branch first; used to confirm the replacement
     * or to offer another branch (MW-5.4 «متوفر في: فرع الظهرة · 1»).
     *
     * @return list<array{public_id: string, name: string, available: int, own: bool}>
     */
    private static function stock(ReplacementRequest $request): array
    {
        $branches = $request->merchant->branches()->where('status', BranchStatus::Active)->orderBy('id')->get();
        $stocks = BranchStock::query()->where('product_variant_id', $request->product_variant_id)
            ->whereIn('branch_id', $branches->modelKeys())->get()->keyBy('branch_id');

        return array_values($branches
            ->sortBy(fn (Branch $branch): int => $branch->id === $request->branch_id ? 0 : 1)
            ->map(fn (Branch $branch): array => [
                'public_id' => $branch->public_id,
                'name' => $branch->name,
                'available' => $stocks->get($branch->id)?->available() ?? 0,
                'own' => $branch->id === $request->branch_id,
            ])->values()->all());
    }

    /**
     * @return list<string>
     */
    private static function photos(ReplacementRequest $request, string $collection): array
    {
        return array_values($request->getMedia($collection)
            ->map(fn (Media $media): string => route('merchant.exchanges.photos.show', [$request, $media->uuid], false))
            ->all());
    }

    private static function image(Product $product): ?string
    {
        $media = $product->getFirstMedia(Product::IMAGES);

        return $media === null ? null : route('merchant.products.images.show', [$product, $media->uuid], false);
    }
}
