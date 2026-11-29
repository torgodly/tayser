<?php

declare(strict_types=1);

namespace App\Exports\Orders;

use App\Data\Orders\OrderListFilter;
use App\Exports\Ledger\RightToLeftSheet;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Support\Money\Lyd;
use App\Support\Orders\OrderPresenter;
use App\Support\Orders\OrderQuery;
use Generator;
use Maatwebsite\Excel\Concerns\FromGenerator;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

/**
 * The store's orders as an Excel sheet («تصدير», MW-3.0), with the list's filters: reference, date
 * (Tripoli), branch, the customer's abbreviated name and masked phone (never more, merchant-web.md
 * §0), products, way of paying, source, pickup or delivery, the customer total and the status. Read
 * in chunks of 500.
 */
final class MerchantOrdersExport implements FromGenerator, ShouldAutoSize, WithEvents, WithHeadings, WithTitle
{
    use RightToLeftSheet;

    public function __construct(private readonly User $actor, private readonly OrderListFilter $filter) {}

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return array_map(fn (string $key): string => __("orders.export.{$key}", locale: 'ar'), [
            'reference', 'created_at', 'branch', 'customer', 'phone', 'items', 'payment_type', 'source', 'fulfilment', 'total', 'status',
        ]);
    }

    public function title(): string
    {
        return __('orders.export.title', locale: 'ar');
    }

    public function generator(): Generator
    {
        $orders = OrderQuery::filtered(Order::query()->visibleTo($this->actor)->with(['customer', 'branch', 'items']), $this->filter)->lazy(500);

        /** @var Order $order */
        foreach ($orders as $order) {
            yield [
                (string) $order->reference,
                $order->created_at->setTimezone(OrderListFilter::TIMEZONE)->format('Y-m-d H:i'),
                $order->branch->name,
                $order->customer->shopperDisplayName(),
                OrderPresenter::maskedPhone($order->customer),
                $order->items->map(fn (OrderItem $item): string => $item->name)->join(' + '),
                $order->payment_type->label('ar'),
                $order->source->label('ar'),
                $order->fulfilment->label('ar'),
                Lyd::ofDirham($order->total_amount)->toDecimalString(),
                $order->status->label('ar'),
            ];
        }
    }
}
