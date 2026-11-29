<?php

declare(strict_types=1);

namespace App\Support\TayserShare;

use App\Contracts\TayserShare\ShareCharges;
use App\Data\Ledger\LedgerPeriod;
use App\Data\TayserShare\ShareChargeMonth;
use App\Enums\Ledger\SaleType;
use App\Models\Merchant;
use App\Support\Money\Lyd;
use Carbon\CarbonImmutable;
use LogicException;

/**
 * Monthly charges read from the share accruals that were not reversed: per month, the installment and cash shares are
 * summed at full precision and each line is rounded once, as the invoice will be.
 */
final class AccruedShareCharges implements ShareCharges
{
    public function monthlyUpTo(Merchant $merchant, CarbonImmutable $month): array
    {
        $end = LedgerPeriod::monthStart($month)->addMonth()->toDateString();

        /** @var array<string, array<string, array{base: int, share: int}>> $months */
        $months = [];

        $rows = $merchant->shareAccruals()->notReversed()->toBase()
            ->selectRaw('accrued_on, sale_type, sum(base_amount) as base, sum(share_amount) as share')
            ->where('accrued_on', '<', $end)
            ->groupBy('accrued_on', 'sale_type')
            ->orderBy('accrued_on')
            ->get();

        foreach ($rows as $row) {
            $key = substr((string) $row->accrued_on, 0, 7);
            $type = (string) $row->sale_type;
            $months[$key][$type]['base'] = ($months[$key][$type]['base'] ?? 0) + (int) $row->base;
            $months[$key][$type]['share'] = ($months[$key][$type]['share'] ?? 0) + (int) $row->share;
        }

        return array_map(
            fn (string $key, array $lines): ShareChargeMonth => $this->month($key, $lines),
            array_keys($months),
            $months,
        );
    }

    /**
     * @param  array<string, array{base?: int, share?: int}>  $lines
     */
    private function month(string $key, array $lines): ShareChargeMonth
    {
        $installment = $lines[SaleType::Installment->value] ?? [];
        $cash = $lines[SaleType::Cash->value] ?? [];

        return new ShareChargeMonth(
            month: CarbonImmutable::createFromFormat('!Y-m', $key, LedgerPeriod::businessTimezone()) ?: throw new LogicException("Bad month {$key}."),
            installmentBase: Lyd::ofDirham($installment['base'] ?? 0),
            installmentShare: Lyd::ofDirham($installment['share'] ?? 0)->roundedToLine(),
            cashBase: Lyd::ofDirham($cash['base'] ?? 0),
            cashShare: Lyd::ofDirham($cash['share'] ?? 0)->roundedToLine(),
        );
    }
}
