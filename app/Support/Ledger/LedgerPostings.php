<?php

declare(strict_types=1);

namespace App\Support\Ledger;

use App\Data\Ledger\Events\CashCollectionEvent;
use App\Data\Ledger\Events\InstallmentEvent;
use App\Data\Ledger\Events\InvoiceEvent;
use App\Data\Ledger\Events\MerchantPaymentEvent;
use App\Data\Ledger\Events\MerchantTransferEvent;
use App\Data\Ledger\Events\SaleEvent;
use App\Data\Ledger\JournalEntryData;
use App\Data\Ledger\JournalLineData as Line;
use App\Enums\Ledger\LedgerAccountCode as A;
use App\Enums\Ledger\LedgerEventType as E;
use App\Enums\Ledger\SaleType;
use App\Models\Bank;
use App\Models\Merchant;
use App\Models\ShareAccrual;
use App\Models\TayserOrganization;
use App\Support\Money\Lyd;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * The posting catalogue: one pure function per money event, mapping its data to the journal
 * entries of every book it touches (rules.md §5 and §8, ADR 0002 §6 and §8). Nothing is read or
 * written here; the domains pass the result to PostLedgerEvent.
 */
final class LedgerPostings
{
    /**
     * An order is placed: the merchant books the customer's total against unearned sales.
     *
     * @return list<JournalEntryData>
     */
    public static function sale(SaleEvent $sale): array
    {
        return [self::entry($sale->merchant, E::Sale, $sale->order, $sale->at, [
            Line::debit(A::CustomerReceivables, $sale->amount, $sale->customer),
            Line::credit(A::UnearnedSales, $sale->amount),
        ])];
    }

    /**
     * The order is delivered: the sale becomes installment or cash revenue.
     *
     * @return list<JournalEntryData>
     */
    public static function delivery(SaleEvent $sale): array
    {
        $revenue = $sale->type === SaleType::Installment ? A::InstallmentSales : A::CashSales;

        return [self::entry($sale->merchant, E::Delivery, $sale->order, $sale->at, [
            Line::debit(A::UnearnedSales, $sale->amount),
            Line::credit($revenue, $sale->amount),
        ])];
    }

    /**
     * The bank took the installment from the salary: the merchant's receivable moves to the bank,
     * and the bank holds the money in clearing until the monthly transfer. Paid in cash at a bank
     * branch, the money comes from the branch's till (1201), not the customer's account (2201).
     *
     * @return list<JournalEntryData>
     */
    public static function installmentDeducted(InstallmentEvent $event): array
    {
        $settled = $event->recoversArrears ? A::OverdueCustomerReceivables : A::CustomerReceivables;
        $bankLines = [
            Line::debit($event->paidAtBranch ? A::BranchCash : A::CustomerAccounts, $event->amount, $event->customer),
            Line::credit(A::DeductionClearing, $event->amount, $event->merchant),
        ];

        if ($event->recoversArrears) {
            $bankLines[] = Line::debit(A::ArrearsContra, $event->amount, $event->customer);
            $bankLines[] = Line::credit(A::InstallmentsInArrears, $event->amount, $event->customer);
        }

        return [
            self::entry($event->merchant, E::InstallmentDeducted, $event->installment, $event->at, [
                Line::debit(A::ReceivableFromBank, $event->amount, $event->bank),
                Line::credit($settled, $event->amount, $event->customer),
            ], $event->attemptKey),
            self::entry($event->bank, E::InstallmentDeducted, $event->installment, $event->at, $bankLines, $event->attemptKey),
        ];
    }

    /**
     * The month's attempts failed: the merchant's installment becomes overdue (no share accrues),
     * and the bank records the arrears on its memorandum accounts. No money moves.
     *
     * @return list<JournalEntryData>
     */
    public static function deductionFailed(InstallmentEvent $event): array
    {
        return [
            self::entry($event->merchant, E::DeductionFailed, $event->installment, $event->at, [
                Line::debit(A::OverdueCustomerReceivables, $event->amount, $event->customer),
                Line::credit(A::CustomerReceivables, $event->amount, $event->customer),
            ], $event->attemptKey),
            self::entry($event->bank, E::DeductionFailed, $event->installment, $event->at, [
                Line::debit(A::InstallmentsInArrears, $event->amount, $event->customer),
                Line::credit(A::ArrearsContra, $event->amount, $event->customer),
            ], $event->attemptKey),
        ];
    }

    /**
     * The bank pays the full deducted total into the merchant's account (one transfer, never split).
     *
     * @return list<JournalEntryData>
     */
    public static function transferToMerchant(MerchantTransferEvent $transfer): array
    {
        return [
            self::entry($transfer->merchant, E::TransferToMerchant, $transfer->transfer, $transfer->at, [
                Line::debit(A::MerchantBankAccount, $transfer->amount),
                Line::credit(A::ReceivableFromBank, $transfer->amount, $transfer->bank),
            ]),
            self::entry($transfer->bank, E::TransferToMerchant, $transfer->transfer, $transfer->at, [
                Line::debit(A::DeductionClearing, $transfer->amount, $transfer->merchant),
                Line::credit(A::PayableToMerchants, $transfer->amount, $transfer->merchant),
            ]),
        ];
    }

    /**
     * Tayser's share accrues: an expense and a not-yet-invoiced payable for the merchant, an unbilled
     * receivable and revenue for Tayser.
     *
     * @return list<JournalEntryData>
     */
    public static function shareAccrued(ShareAccrual $accrual, Merchant $merchant, TayserOrganization $tayser): array
    {
        $share = $accrual->share();
        $revenue = $accrual->sale_type === SaleType::Installment ? A::InstallmentShareRevenue : A::CashShareRevenue;
        $at = CarbonImmutable::instance($accrual->accrued_at);

        return [
            self::entry($merchant, E::ShareAccrued, $accrual, $at, [
                Line::debit(A::TayserShareExpense, $share),
                Line::credit(A::AccruedTayserShare, $share, $tayser),
            ]),
            self::entry($tayser, E::ShareAccrued, $accrual, $at, [
                Line::debit(A::UnbilledShareReceivable, $share, $merchant),
                Line::credit($revenue, $share),
            ]),
        ];
    }

    /**
     * The monthly invoice bills the accruals; its rounding residue goes to each book's rounding account.
     *
     * @return list<JournalEntryData>
     */
    public static function invoiceIssued(InvoiceEvent $invoice): array
    {
        $residue = $invoice->invoicedTotal->minus($invoice->accruedTotal);

        return [
            self::entry($invoice->merchant, E::InvoiceIssued, $invoice->invoice, $invoice->at, self::withoutZero([
                Line::debit(A::AccruedTayserShare, $invoice->accruedTotal, $invoice->tayser),
                Line::signed(A::MerchantRounding, $residue),
                Line::credit(A::TayserSharePayable, $invoice->invoicedTotal, $invoice->tayser),
            ])),
            self::entry($invoice->tayser, E::InvoiceIssued, $invoice->invoice, $invoice->at, self::withoutZero([
                Line::debit(A::ReceivableFromMerchants, $invoice->invoicedTotal, $invoice->merchant),
                Line::signed(A::TayserRounding, $invoice->accruedTotal->minus($invoice->invoicedTotal)),
                Line::credit(A::UnbilledShareReceivable, $invoice->accruedTotal, $invoice->merchant),
            ])),
        ];
    }

    /**
     * Finance records a merchant's off-system payment of the share.
     *
     * @return list<JournalEntryData>
     */
    public static function merchantPaymentRecorded(MerchantPaymentEvent $payment): array
    {
        return [
            self::entry($payment->merchant, E::MerchantPaymentRecorded, $payment->payment, $payment->at, [
                Line::debit(A::TayserSharePayable, $payment->amount, $payment->tayser),
                Line::credit($payment->paidInCash ? A::MerchantCashOnHand : A::MerchantBankAccount, $payment->amount),
            ]),
            self::entry($payment->tayser, E::MerchantPaymentRecorded, $payment->payment, $payment->at, [
                Line::debit(A::TayserCashAndBank, $payment->amount),
                Line::credit(A::ReceivableFromMerchants, $payment->amount, $payment->merchant),
            ]),
        ];
    }

    /**
     * The customer pays a cash order: to the driver (cash with drivers) or at the branch.
     *
     * @return list<JournalEntryData>
     */
    public static function cashCollected(CashCollectionEvent $cash): array
    {
        $holder = $cash->driver === null
            ? Line::debit(A::MerchantCashOnHand, $cash->expected)
            : Line::debit(A::CashWithDrivers, $cash->expected, $cash->driver);

        return [self::entry($cash->merchant, E::CashCollected, $cash->collection, $cash->at, [
            $holder,
            Line::credit(A::CustomerReceivables, $cash->expected, $cash->customer),
        ])];
    }

    /**
     * The driver hands the cash to the branch; a shortage (or surplus) lands on driver cash differences.
     *
     * @return list<JournalEntryData>
     */
    public static function cashHandedToBranch(CashCollectionEvent $cash): array
    {
        $driver = $cash->driver ?? throw new InvalidArgumentException('Only cash held by a driver is handed to a branch.');

        return [self::entry($cash->merchant, E::CashHandedToBranch, $cash->collection, $cash->at, self::withoutZero([
            Line::debit(A::MerchantCashOnHand, $cash->received),
            Line::signed(A::DriverCashDifferences, $cash->expected->minus($cash->received), $driver),
            Line::credit(A::CashWithDrivers, $cash->expected, $driver),
        ]))];
    }

    /**
     * A driver's cash difference settled (MW-4.4): handed over later, the cash reaches the till
     * (Dr cash on hand); deducted by agreement, it becomes a receivable from the driver, recovered
     * from the driver's pay outside Tayser. Either way driver cash differences (5112) is cleared
     * for that driver. A surplus (negative difference) mirrors it: returned to the driver from the
     * till, or owed to the driver.
     *
     * @return list<JournalEntryData>
     */
    public static function driverCashSettled(Merchant $merchant, Model $settlement, Model $driver, Lyd $difference, bool $handedOver, CarbonImmutable $at): array
    {
        $recovered = $handedOver ? Line::signed(A::MerchantCashOnHand, $difference) : Line::signed(A::ReceivableFromDrivers, $difference, $driver);

        return [self::entry($merchant, E::DriverCashSettled, $settlement, $at, [
            $recovered,
            Line::signed(A::DriverCashDifferences, Lyd::zero()->minus($difference), $driver),
        ])];
    }

    /**
     * @param  list<Line>  $lines
     */
    private static function entry(Merchant|Bank|TayserOrganization $book, E $event, Model $source, CarbonImmutable $at, array $lines, string $key = JournalEntryData::DEFAULT_KEY): JournalEntryData
    {
        return new JournalEntryData($book, $event, $source, $lines, $event->memo(), $at, $key);
    }

    /**
     * @param  list<Line>  $lines
     * @return list<Line>
     */
    private static function withoutZero(array $lines): array
    {
        return array_values(array_filter($lines, fn (Line $line): bool => ! ($line->debit->isZero() && $line->credit->isZero())));
    }
}
