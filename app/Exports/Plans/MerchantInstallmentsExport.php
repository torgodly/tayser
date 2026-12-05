<?php

declare(strict_types=1);

namespace App\Exports\Plans;

use App\Data\Plans\InstallmentListFilter;
use App\Exports\Ledger\RightToLeftSheet;
use App\Models\Installment;
use App\Models\Merchant;
use App\Models\User;
use App\Support\Deductions\DeductionCalendar;
use App\Support\Money\Lyd;
use App\Support\Phone\LibyanPhone;
use Generator;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromGenerator;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

/**
 * The month's installments as an Excel sheet («تصدير», MW-6.0), as filtered on the page: order, customer (abbreviated),
 * masked phone, product, installment number, month, amount, status and the day it was collected. Never a salary,
 * limit or account. Read in chunks.
 */
final class MerchantInstallmentsExport implements FromGenerator, ShouldAutoSize, WithEvents, WithHeadings, WithTitle
{
    use RightToLeftSheet;

    public function __construct(private readonly User $actor, private readonly Merchant $merchant, private readonly InstallmentListFilter $filter) {}

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return array_map(fn (string $key): string => __("collections.export.installments.{$key}", locale: 'ar'), [
            'order', 'customer', 'phone', 'product', 'sequence', 'month', 'amount', 'status', 'deducted_at',
        ]);
    }

    public function title(): string
    {
        return __('collections.export.installments.title', locale: 'ar');
    }

    public function generator(): Generator
    {
        $installments = Installment::query()->ofMerchantMonth($this->merchant, $this->filter, $this->actor->branch_id)
            ->matching($this->filter->search)
            ->when($this->filter->statuses() !== null, fn (Builder $query) => $query->whereIn('status', $this->filter->statuses() ?? []))
            ->with(['plan.customer', 'plan.order.items'])->orderBy('id')->lazy(500);

        /** @var Installment $installment */
        foreach ($installments as $installment) {
            yield [
                $installment->plan->order->reference,
                $installment->plan->customer->shopperDisplayName(),
                LibyanPhone::mask($installment->plan->customer->phone),
                (string) $installment->plan->order->items->first()?->name,
                $installment->sequence.' / '.$installment->plan->months,
                $installment->due_month->format('Y-m'),
                Lyd::ofDirham($installment->amount)->toDecimalString(),
                __('collections.enums.installment_status.'.$installment->status->getValue(), locale: 'ar'),
                $installment->deducted_at === null ? '' : DeductionCalendar::today($installment->deducted_at)->toDateString(),
            ];
        }
    }
}
