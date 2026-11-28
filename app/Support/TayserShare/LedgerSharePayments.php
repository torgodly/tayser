<?php

declare(strict_types=1);

namespace App\Support\TayserShare;

use App\Contracts\TayserShare\SharePayments;
use App\Data\Ledger\LedgerFigure;
use App\Data\Ledger\LedgerPeriod;
use App\Enums\Ledger\LedgerAccountCode;
use App\Enums\Ledger\LedgerEventType;
use App\Models\Merchant;
use App\Models\TayserOrganization;
use App\Support\Ledger\LedgerLines;
use App\Support\Money\Lyd;
use Carbon\CarbonImmutable;

/**
 * Payments read from Tayser's book: credits to the merchant's receivable posted as recorded
 * payments, minus the reversals of such payments.
 */
final class LedgerSharePayments implements SharePayments
{
    public function paidBefore(Merchant $merchant, CarbonImmutable $asOf): Lyd
    {
        $totals = LedgerLines::totals(self::figure($merchant, TayserOrganization::current(), LedgerPeriod::before($asOf)));

        return Lyd::ofDirham($totals['credit'] - $totals['debit']);
    }

    /**
     * The journal lines behind a merchant's paid figure, in Tayser's book.
     */
    public static function figure(Merchant $merchant, TayserOrganization $tayser, LedgerPeriod $period): LedgerFigure
    {
        return new LedgerFigure(
            book: $tayser,
            accounts: [LedgerAccountCode::ReceivableFromMerchants],
            period: $period,
            counterparty: $merchant,
            events: [LedgerEventType::MerchantPaymentRecorded],
        );
    }
}
