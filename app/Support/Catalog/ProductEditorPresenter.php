<?php

declare(strict_types=1);

namespace App\Support\Catalog;

use App\Actions\Catalog\QuoteCustomerPrice;
use App\Data\Catalog\CustomerPriceQuote;
use App\Enums\Plans\PlanDuration;
use App\Models\Branch;
use App\Models\BranchStock;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\States\Orders\OrderStatus\Accepted;
use App\States\Orders\OrderStatus\NewOrder;
use App\States\Orders\OrderStatus\OnHold;
use App\States\Orders\OrderStatus\PartiallyRejected;
use App\States\Orders\OrderStatus\Preparing;
use App\States\Orders\OrderStatus\Ready;
use App\States\Orders\OrderStatus\WithDriver;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

/**
 * One product in the MW-2.0 quick edit and the MW-2.1 panels (edit, extra prices, options and
 * stock): the merchant's own prices, every variant with its stock per branch (and whether the
 * actor may change it), the customer prices from the quote, the open orders that keep their price,
 * the active bundles it is in and who edited it last.
 */
final class ProductEditorPresenter
{
    /** Order states whose price is already fixed and still in progress. */
    private const array OPEN_ORDER_STATES = [NewOrder::class, OnHold::class, PartiallyRejected::class, Accepted::class, Preparing::class, Ready::class, WithDriver::class];

    /**
     * @param  Collection<int, Branch>  $branches
     * @return array<string, mixed>
     */
    public static function details(User $actor, Product $product, Collection $branches): array
    {
        $product->loadMissing(['merchant', 'category', 'media', 'lastEditedBy', 'variants.stocks']);
        $product->variants->each->setRelation('product', $product);

        return [
            'public_id' => $product->public_id,
            'name' => $product->name,
            'sku' => $product->sku,
            'description' => $product->description,
            'specs' => array_map(fn (string $label, string $value): array => ['label' => $label, 'value' => $value], array_keys($product->specs ?? []), array_values($product->specs ?? [])),
            'category' => $product->category->public_id,
            'status' => $product->status->getValue(),
            'hidden_by_tayser' => $product->isHiddenByTayser(),
            'prices' => [
                'installment' => $product->merchant_installment_amount,
                'cash' => $product->merchant_cash_amount,
                'compare_at' => $product->compare_at_amount,
                'cost' => $product->cost_amount,
                'delivery_fee' => $product->delivery_fee_amount,
            ],
            'allowed_plan_months' => array_map(fn (PlanDuration $months): int => $months->value, $product->allowedPlanDurations()),
            'images' => MerchantProductPresenter::images($product),
            'variants' => array_values($product->variants->map(fn (ProductVariant $variant): array => self::variant($actor, $product, $variant, $branches))->all()),
            'open_orders' => self::openOrders($product),
            'active_bundles' => array_values($product->bundles()->active()->orderBy('name')->pluck('name')->all()),
            'last_edited' => $product->lastEditedBy === null || $product->last_edited_at === null ? null
                : ['by' => $product->lastEditedBy->name, 'at' => $product->last_edited_at->toIso8601String()],
        ];
    }

    /**
     * @param  Collection<int, Branch>  $branches
     * @return array<string, mixed>
     */
    private static function variant(User $actor, Product $product, ProductVariant $variant, Collection $branches): array
    {
        $stocks = $variant->stocks->keyBy('branch_id');

        return [
            'public_id' => $variant->public_id,
            'label' => $variant->optionsLabel(),
            'options' => $variant->options,
            'sku' => $variant->sku,
            'price' => $variant->merchantInstallmentPrice()?->dirham(),
            'cash_price' => $variant->merchantCashPrice()?->dirham(),
            'quote' => self::quote(QuoteCustomerPrice::run($variant)),
            'stocks' => array_values($branches->map(fn (Branch $branch): array => self::stock($stocks->get($branch->id), $branch, Gate::forUser($actor)->allows('manageStock', [$product, $branch])))->all()),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function stock(?BranchStock $stock, Branch $branch, bool $canManage): array
    {
        return [
            'branch' => ['public_id' => $branch->public_id, 'name' => $branch->name],
            'quantity' => $stock->quantity ?? 0,
            'reserved' => $stock->reserved ?? 0,
            'available' => $stock?->available() ?? 0,
            'is_available' => $stock->is_available ?? true,
            'can_manage' => $canManage,
        ];
    }

    /**
     * The customer prices a merchant may see: the installment price with its longest plan, and
     * the cash price while cash is open. Never the rate.
     *
     * @return array{installment_price: int|null, plan: array{months: int, monthly_amount: int, last_amount: int, total_amount: int}|null, cash_price: int|null}
     */
    public static function quote(CustomerPriceQuote $quote): array
    {
        return [
            'installment_price' => $quote->installmentPrice?->dirham(),
            'plan' => $quote->featuredPlan()?->toArray(),
            'cash_price' => $quote->cashPrice?->dirham(),
        ];
    }

    private static function openOrders(Product $product): int
    {
        return Order::query()->whereBelongsTo($product->merchant)
            ->whereState('status', self::OPEN_ORDER_STATES)
            ->whereHas('items.variant', fn (Builder $variant) => $variant->whereBelongsTo($product))
            ->count();
    }
}
