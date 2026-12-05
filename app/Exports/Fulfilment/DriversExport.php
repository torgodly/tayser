<?php

declare(strict_types=1);

namespace App\Exports\Fulfilment;

use App\Data\Fulfilment\DriverListFilter;
use App\Exports\Ledger\RightToLeftSheet;
use App\Models\Driver;
use App\Models\Merchant;
use App\Models\User;
use App\Support\Database\ContainsText;
use App\Support\Fulfilment\DriverLoad;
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
 * The driver registry as an Excel sheet («تصدير», MW-4.4): name, phone, branch, vehicle, status, orders with them
 * now, handed over today, cash in custody and the shortfall and surplus not settled (apart, never netted). Read in chunks.
 */
final class DriversExport implements FromGenerator, ShouldAutoSize, WithEvents, WithHeadings, WithTitle
{
    use RightToLeftSheet;

    public function __construct(private readonly User $actor, private readonly Merchant $merchant, private readonly DriverListFilter $filter) {}

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return array_map(fn (string $key): string => __("fulfilment.export.drivers.{$key}", locale: 'ar'), [
            'name', 'phone', 'branch', 'vehicle', 'status', 'load', 'delivered_today', 'cash', 'shortfall', 'surplus',
        ]);
    }

    public function title(): string
    {
        return __('fulfilment.export.drivers.title', locale: 'ar');
    }

    public function generator(): Generator
    {
        $drivers = DriverLoad::withLoad($this->merchant->drivers()->getQuery())->with('branch')
            ->when($this->actor->branch_id !== null, fn (Builder $query) => $query->where('branch_id', $this->actor->branch_id))
            ->when($this->filter->branch !== null, fn (Builder $query) => $query->whereBelongsTo($this->filter->branch))
            ->when($this->filter->status !== null, fn (Builder $query) => $query->where('status', $this->filter->status))
            ->when(trim((string) $this->filter->search) !== '', fn (Builder $query) => ContainsText::where($query, 'name', trim((string) $this->filter->search)))
            ->orderBy('status')->orderBy('name')->orderBy('id')->lazy(500);

        /** @var Driver $driver */
        foreach ($drivers as $driver) {
            yield [
                $driver->name,
                LibyanPhone::display($driver->phone),
                $driver->branch->name,
                $driver->vehicle ?? '',
                $driver->status->label('ar'),
                (int) $driver->getAttribute('load_count'),
                (int) $driver->getAttribute('delivered_today_count'),
                Lyd::ofDirham((int) $driver->getAttribute('cash_in_custody_amount'))->toDecimalString(),
                Lyd::ofDirham((int) $driver->getAttribute('cash_shortfall'))->toDecimalString(),
                Lyd::ofDirham((int) $driver->getAttribute('cash_surplus'))->toDecimalString(),
            ];
        }
    }
}
