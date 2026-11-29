<?php

declare(strict_types=1);

namespace App\Support\Billing;

use App\Data\Billing\InvoiceDraft;
use App\Enums\Ledger\SaleType;
use App\Models\Merchant;
use App\Models\ShareAccrual;
use App\Support\Money\Lyd;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Builds an invoice from the merchant's accruals that are neither reversed nor billed yet, earned
 * before the end of the billed month (rules.md R5.1–R5.3). An accrual dated in a month whose invoice
 * was already issued is billed by the next invoice, so nothing is billed twice or never.
 */
final class InvoiceDrafting
{
    public static function draft(Merchant $merchant, CarbonImmutable $period): InvoiceDraft
    {
        $accruals = self::unbilled($merchant, $period)->get(['id', 'sale_type', 'base_amount', 'share_amount', 'rate_bps']);
        $sum = fn (SaleType $type, string $column): Lyd => Lyd::ofDirham((int) $accruals->where('sale_type', $type)->sum($column));
        $rates = $accruals->pluck('rate_bps')->unique()->values();

        return new InvoiceDraft(
            accrualIds: array_values($accruals->pluck('id')->map(fn (mixed $id): int => (int) $id)->all()),
            installmentBase: $sum(SaleType::Installment, 'base_amount'),
            installmentAccrued: $sum(SaleType::Installment, 'share_amount'),
            cashBase: $sum(SaleType::Cash, 'base_amount'),
            cashAccrued: $sum(SaleType::Cash, 'share_amount'),
            rateBps: $rates->count() === 1 ? (int) $rates->first() : null,
        );
    }

    /**
     * @return Builder<ShareAccrual>
     */
    public static function unbilled(Merchant $merchant, CarbonImmutable $period): Builder
    {
        return ShareAccrual::query()
            ->whereBelongsTo($merchant)
            ->notReversed()
            ->notInvoiced()
            ->where('accrued_on', '<', $period->addMonth()->toDateString())
            ->orderBy('id');
    }

    /**
     * Merchants with something left to bill for a month that has ended.
     *
     * @return Builder<Merchant>
     */
    public static function merchantsToBill(CarbonImmutable $period): Builder
    {
        return Merchant::query()->whereHas('shareAccruals', fn (Builder $accruals) => $accruals
            ->notReversed()->notInvoiced()->where('accrued_on', '<', $period->addMonth()->toDateString()));
    }
}
