<?php

declare(strict_types=1);

namespace App\Support\Billing;

use App\Data\Billing\ProfitAndLossLine;
use App\Enums\Orders\OrderItemStatus;
use App\Models\Category;
use App\Models\Contracts\CollectedInstallment;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ShareAccrual;
use App\Support\Money\Lyd;

/**
 * Adds collected sales into profit-and-loss categories: a delivered cash order is spread over its
 * accepted lines (the share in proportion to each line, the last line taking the remainder); a
 * collected installment counts against its order line, with the line's cost in proportion to the
 * amount collected (half-up to the dirham). Anything else lands in an untraced line.
 */
final class ProfitAndLossTally
{
    /** @var array<int|string, array{category: Category|null, revenue: int, cost: int, share: int, missing: array<int, true>}> */
    private array $lines = [];

    public function add(ShareAccrual $accrual): void
    {
        $source = $accrual->source;

        match (true) {
            $source instanceof Order => $this->addCashOrder($source, $accrual),
            $source instanceof CollectedInstallment && $source->collectedOrderItem() !== null => $this->addItem(
                $source->collectedOrderItem(), $accrual->base_amount, $accrual->share_amount, $accrual->base_amount,
            ),
            default => $this->addUntraced($accrual),
        };
    }

    /**
     * @return list<ProfitAndLossLine>
     */
    public function lines(): array
    {
        return array_values(array_map(fn (array $line): ProfitAndLossLine => new ProfitAndLossLine(
            $line['category'], Lyd::ofDirham($line['revenue']), Lyd::ofDirham($line['cost']), Lyd::ofDirham($line['share']), count($line['missing']),
        ), $this->lines));
    }

    private function addCashOrder(Order $order, ShareAccrual $accrual): void
    {
        $items = $order->items->filter(fn (OrderItem $item): bool => $item->status !== OrderItemStatus::Rejected)->values();
        $total = (int) $items->sum('line_amount');
        $shareLeft = $accrual->share_amount;

        if ($items->isEmpty()) {
            $this->addUntraced($accrual);
        }

        foreach ($items as $index => $item) {
            $share = $index === $items->count() - 1 ? $shareLeft : self::proportion($accrual->share_amount, $item->line_amount, $total);
            $shareLeft -= $share;
            $this->addItem($item, $item->line_amount, $share, $item->line_amount);
        }
    }

    private function addItem(OrderItem $item, int $revenue, int $share, int $collected): void
    {
        $product = $item->variant?->product;

        if ($product === null) {
            $line = &$this->line('untraced', null); // a bundle line spans several categories
            $line['revenue'] += $revenue;
            $line['share'] += $share;

            return;
        }

        $line = &$this->line($product->category_id, $product->category);
        $line['revenue'] += $revenue;
        $line['share'] += $share;

        if ($product->cost_amount === null) {
            $line['missing'][$product->id] = true;

            return;
        }

        $line['cost'] += self::proportion($product->cost_amount * $item->quantity, $collected, $item->line_amount);
    }

    private function addUntraced(ShareAccrual $accrual): void
    {
        $line = &$this->line('untraced', null);
        $line['revenue'] += $accrual->base_amount;
        $line['share'] += $accrual->share_amount;
    }

    /**
     * @return array{category: Category|null, revenue: int, cost: int, share: int, missing: array<int, true>}
     */
    private function &line(int|string $key, ?Category $category): array
    {
        $this->lines[$key] ??= ['category' => $category, 'revenue' => 0, 'cost' => 0, 'share' => 0, 'missing' => []];

        return $this->lines[$key];
    }

    /**
     * amount × part ÷ whole, rounded half-up to the dirham.
     */
    private static function proportion(int $amount, int $part, int $whole): int
    {
        return $whole === 0 ? 0 : intdiv(2 * $amount * $part + $whole, 2 * $whole);
    }
}
