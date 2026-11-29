<?php

declare(strict_types=1);

namespace App\Support\Billing;

use App\Contracts\TayserShare\ShareCharges;
use App\Data\Ledger\LedgerPeriod;
use App\Data\TayserShare\ShareChargeMonth;
use App\Enums\Ledger\SaleType;
use App\Models\Merchant;
use App\Models\ShareAccrual;
use App\Support\Money\Lyd;
use Carbon\CarbonImmutable;
use LogicException;

/**
 * Monthly charges once invoices exist (ADR 0006 §6, rebound by the billing domain): a month with an
 * issued invoice charges exactly its lines; accruals not billed yet (the running month, or a late
 * accrual waiting for the next invoice) are added to their own Tripoli month, each line rounded once
 * as the invoice will be. So the statement and the invoices always agree.
 */
final class InvoicedShareCharges implements ShareCharges
{
    public function monthlyUpTo(Merchant $merchant, CarbonImmutable $month): array
    {
        $end = LedgerPeriod::monthStart($month)->addMonth()->toDateString();
        $months = [];

        foreach ($merchant->tayserInvoices()->billed()->where('period_start', '<', $end)->get() as $invoice) {
            $months[$invoice->period_start->format('Y-m')][] = [
                Lyd::ofDirham($invoice->installment_base_amount), Lyd::ofDirham($invoice->installment_share_amount),
                Lyd::ofDirham($invoice->cash_base_amount), Lyd::ofDirham($invoice->cash_share_amount),
            ];
        }

        foreach ($this->unbilled($merchant, $end) as $key => $lines) {
            $months[$key][] = $lines;
        }

        ksort($months);

        return array_map(fn (string $key, array $parts): ShareChargeMonth => $this->month($key, $parts), array_keys($months), $months);
    }

    /**
     * @return array<string, array{Lyd, Lyd, Lyd, Lyd}>
     */
    private function unbilled(Merchant $merchant, string $end): array
    {
        $rows = ShareAccrual::query()->whereBelongsTo($merchant)->notReversed()->notInvoiced()->toBase()
            ->selectRaw('accrued_on, sale_type, sum(base_amount) as base, sum(share_amount) as share')
            ->where('accrued_on', '<', $end)->groupBy('accrued_on', 'sale_type')->get();
        $sums = [];

        foreach ($rows as $row) {
            $key = substr((string) $row->accrued_on, 0, 7);
            $type = (string) $row->sale_type;
            $sums[$key][$type]['base'] = ($sums[$key][$type]['base'] ?? 0) + (int) $row->base;
            $sums[$key][$type]['share'] = ($sums[$key][$type]['share'] ?? 0) + (int) $row->share;
        }

        return array_map(fn (array $lines): array => [
            Lyd::ofDirham($lines[SaleType::Installment->value]['base'] ?? 0),
            Lyd::ofDirham($lines[SaleType::Installment->value]['share'] ?? 0)->roundedToLine(),
            Lyd::ofDirham($lines[SaleType::Cash->value]['base'] ?? 0),
            Lyd::ofDirham($lines[SaleType::Cash->value]['share'] ?? 0)->roundedToLine(),
        ], $sums);
    }

    /**
     * @param  list<array{Lyd, Lyd, Lyd, Lyd}>  $parts
     */
    private function month(string $key, array $parts): ShareChargeMonth
    {
        $sum = fn (int $index): Lyd => Lyd::sum(...array_map(fn (array $part): Lyd => $part[$index], $parts));

        return new ShareChargeMonth(
            month: CarbonImmutable::createFromFormat('!Y-m', $key, LedgerPeriod::businessTimezone()) ?: throw new LogicException("Bad month {$key}."),
            installmentBase: $sum(0),
            installmentShare: $sum(1),
            cashBase: $sum(2),
            cashShare: $sum(3),
        );
    }
}
