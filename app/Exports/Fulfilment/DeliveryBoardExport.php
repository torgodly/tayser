<?php

declare(strict_types=1);

namespace App\Exports\Fulfilment;

use App\Data\Fulfilment\DeliveryBoardFilter;
use App\Exports\Ledger\RightToLeftSheet;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Support\Fulfilment\DeliveryBoardQuery;
use App\Support\Money\Lyd;
use App\Support\Orders\OrderPresenter;
use Generator;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromGenerator;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

/**
 * The delivery board as an Excel sheet («تصدير», MW-4.0) with the board's filters: the order, branch, the customer's
 * abbreviated name and masked phone (merchant-web.md §0), products, pickup or delivery, the total, the driver and
 * the board's state. Read in chunks.
 */
final class DeliveryBoardExport implements FromGenerator, ShouldAutoSize, WithEvents, WithHeadings, WithTitle
{
    use RightToLeftSheet;

    public function __construct(private readonly User $actor, private readonly Merchant $merchant, private readonly DeliveryBoardFilter $filter) {}

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return array_map(fn (string $key): string => __("fulfilment.export.delivery.{$key}", locale: 'ar'), [
            'reference', 'branch', 'customer', 'phone', 'items', 'fulfilment', 'total', 'driver', 'state',
        ]);
    }

    public function title(): string
    {
        return __('fulfilment.export.delivery.title', locale: 'ar');
    }

    public function generator(): Generator
    {
        $search = trim((string) $this->filter->search);
        $orders = DeliveryBoardQuery::onTab(DeliveryBoardQuery::scoped($this->actor, $this->merchant), $this->filter->tab)
            ->when($this->filter->branch !== null, fn (Builder $query) => $query->whereBelongsTo($this->filter->branch))
            ->when($search !== '', fn (Builder $query) => DeliveryBoardQuery::search($query, $search))
            ->when($this->filter->fulfilment !== null, fn (Builder $query) => $query->where('fulfilment', $this->filter->fulfilment))
            ->with(['customer', 'branch', 'items', 'latestDelivery.driver', 'cashCollection'])
            ->orderByDesc('ready_at')->orderByDesc('id')->lazy(500);

        /** @var Order $order */
        foreach ($orders as $order) {
            yield [
                (string) $order->reference,
                $order->branch->name,
                $order->customer->shopperDisplayName(),
                OrderPresenter::maskedPhone($order->customer),
                $order->items->map(fn (OrderItem $item): string => $item->name)->join(' + '),
                $order->fulfilment->label('ar'),
                Lyd::ofDirham($order->total_amount)->toDecimalString(),
                $order->latestDelivery?->driver->name ?? '',
                DeliveryBoardQuery::tabOf($order)?->label('ar') ?? '',
            ];
        }
    }
}
