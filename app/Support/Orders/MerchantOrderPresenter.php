<?php

declare(strict_types=1);

namespace App\Support\Orders;

use App\Enums\Orders\OrderHoldReason;
use App\Enums\Organizations\BranchStatus;
use App\Models\Branch;
use App\Models\BranchStock;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\States\Orders\OrderStatus\OnHold;
use Illuminate\Support\Collection;

/**
 * The merchant's view of orders on «الطلبات» (MW-3.0 – MW-3.4), on top of the allow-listed
 * OrderPresenter shapes: the line names and dates a row shows, whether the order is the store's part
 * of a two-store checkout, and, in the side panel, each line's store price, category, photo and the
 * stock left at the branch, plus what a hold needs (the monthly difference only, never the customer's
 * available amount; the branches that can take a sold-out order).
 */
final class MerchantOrderPresenter
{
    /**
     * Needs customer, branch and items loaded.
     *
     * @param  Collection<int, int>  $splitCheckouts  checkout ids shared with another store
     * @return array<string, mixed>
     */
    public static function row(Order $order, Collection $splitCheckouts): array
    {
        return [
            ...OrderPresenter::row($order),
            'customer_first_name' => self::firstName($order),
            'customer_gender' => $order->customer->gender?->value,
            'items' => $order->items->pluck('name')->values()->all(),
            'split' => $order->checkout_id !== null && $splitCheckouts->contains($order->checkout_id),
            'fulfilment' => $order->fulfilment->value,
            'held_from' => $order->held_from,
            'deadline_paused' => $order->deadline_paused_at !== null,
            'auto_accepted' => $order->auto_accepted,
            'accepted_at' => $order->accepted_at?->toIso8601String(),
            'ready_at' => $order->ready_at?->toIso8601String(),
            'delivered_at' => $order->delivered_at?->toIso8601String(),
            'closed_at' => $order->closed_at?->toIso8601String(),
        ];
    }

    /**
     * The side panel. Needs customer, branch, merchant, items.variant.product (category, media) and
     * events.actor loaded.
     *
     * @param  Collection<int, int>  $splitCheckouts
     * @return array<string, mixed>
     */
    public static function panel(Order $order, bool $withFinancials, Collection $splitCheckouts, ?int $monthlyDifference): array
    {
        $details = OrderPresenter::details($order, $withFinancials);
        $details['items'] = self::items($order);

        return [
            ...self::row($order, $splitCheckouts),
            ...$details,
            'customer_first_name' => self::firstName($order),
            'hold' => self::hold($order, $monthlyDifference),
        ];
    }

    /**
     * The order's lines as the side panels' Product Card draws them (MW-3.1, MW-4.1): the store's own price, the
     * category, the photo and the stock left at the order's branch. Needs items.variant.product (category, media).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function items(Order $order): array
    {
        $stocks = self::stocks($order, [$order->branch_id]);

        return $order->items->map(fn (OrderItem $item): array => [
            ...OrderPresenter::item($item),
            'merchant_unit_amount' => $order->isInstallment() ? $item->merchant_installment_unit_amount : $item->merchant_cash_unit_amount,
            'category' => $item->variant?->product->category->name(),
            'image' => $item->variant === null ? null : self::image($item->variant->product),
            'available' => $item->variant === null ? null : ($stocks->get("{$item->product_variant_id}:{$order->branch_id}")?->available() ?? 0),
            ...self::noun($item),
        ])->values()->all();
    }

    /**
     * Checkout ids among these orders that another store also sells in (GS3-03 «طلب من محلين»).
     *
     * @param  iterable<Order>  $orders
     * @return Collection<int, int>
     */
    public static function splitCheckouts(iterable $orders): Collection
    {
        $orders = collect($orders);
        $checkouts = $orders->pluck('checkout_id')->filter()->unique()->values();

        if ($checkouts->isEmpty()) {
            return collect();
        }

        return Order::query()->whereIn('checkout_id', $checkouts)
            ->toBase()->selectRaw('checkout_id, count(distinct merchant_id) as stores')->groupBy('checkout_id')
            ->havingRaw('count(distinct merchant_id) > 1')->pluck('checkout_id')->map(fn (mixed $id): int => (int) $id);
    }

    /**
     * What a held order's window shows (MW-3.4): the cause, whether the deadline is paused, the monthly
     * difference when the customer's limit changed, and, when a line sold out, that line and the other
     * active branches that have every open line in stock.
     *
     * @return array<string, mixed>|null
     */
    private static function hold(Order $order, ?int $monthlyDifference): ?array
    {
        if (! $order->status instanceof OnHold || $order->hold_reason === null) {
            return null;
        }

        $soldOut = $order->hold_reason === OrderHoldReason::OutOfStock ? self::soldOut($order) : null;

        return [
            'reason' => $order->hold_reason->value,
            'difference_amount' => $order->hold_reason === OrderHoldReason::CapacityChanged ? $monthlyDifference : null,
            'sold_out_item' => $soldOut?->name,
            'sold_out' => $soldOut === null ? null : self::noun($soldOut),
            'transfer_branches' => $soldOut === null ? [] : self::transferBranches($order, $soldOut),
            'next_retry_at' => $order->hold_reason === OrderHoldReason::BankUnreachable ? BankPinningRetry::nextRunAt()->toIso8601String() : null,
        ];
    }

    private static function soldOut(Order $order): ?OrderItem
    {
        $available = BranchStock::query()->whereBelongsTo($order->branch)->where('is_available', true)
            ->whereIn('product_variant_id', $order->items->pluck('product_variant_id'))->pluck('product_variant_id');

        return OrderLifecycle::openItems($order)->first(fn (OrderItem $item): bool => ! $available->contains($item->product_variant_id));
    }

    /**
     * @return list<array{public_id: string, name: string, available: int}>
     */
    private static function transferBranches(Order $order, OrderItem $soldOut): array
    {
        $items = OrderLifecycle::openItems($order);
        $branches = $order->merchant->branches()->where('status', BranchStatus::Active)->whereKeyNot($order->branch_id)->orderBy('id')->get();
        $stocks = self::stocks($order, $branches->map(fn (Branch $branch): int => $branch->id)->all());

        return array_values($branches->filter(fn (Branch $branch): bool => $items->every(function (OrderItem $item) use ($stocks, $branch): bool {
            $stock = $stocks->get("{$item->product_variant_id}:{$branch->id}");

            return $stock !== null && $stock->is_available && $stock->available() >= $item->quantity;
        }))->map(fn (Branch $branch): array => [
            'public_id' => $branch->public_id,
            'name' => $branch->name,
            'available' => $stocks->get("{$soldOut->product_variant_id}:{$branch->id}")?->available() ?? 0,
        ])->values()->all());
    }

    /**
     * @param  array<int, int>  $branchIds
     * @return Collection<string, BranchStock>
     */
    private static function stocks(Order $order, array $branchIds): Collection
    {
        return BranchStock::query()->whereIn('branch_id', $branchIds)
            ->whereIn('product_variant_id', $order->items->pluck('product_variant_id'))->get()
            ->keyBy(fn (BranchStock $stock): string => "{$stock->product_variant_id}:{$stock->branch_id}");
    }

    /**
     * The common noun the copy names a line by and its grammatical gender («الغسالة», feminine), from the product;
     * null for a bundle line or a product without one (the copy then says «المنتج»).
     *
     * @return array{noun: string|null, grammatical_gender: string|null}
     */
    private static function noun(OrderItem $item): array
    {
        $product = $item->variant?->product;

        return ['noun' => $product?->noun, 'grammatical_gender' => $product?->noun === null ? null : $product->grammatical_gender?->value];
    }

    private static function image(Product $product): ?string
    {
        $media = $product->getFirstMedia(Product::IMAGES);

        return $media === null ? null : route('merchant.products.images.show', [$product, $media->uuid], false);
    }

    /**
     * «طلب جديد من سالم»: the first name only, never the family name.
     */
    private static function firstName(Order $order): string
    {
        return explode(' ', $order->customer->shopperDisplayName())[0];
    }
}
