<?php

declare(strict_types=1);

namespace App\Enums\Ledger;

use App\Enums\Organizations\OrganizationType;

/**
 * The seeded chart of accounts of every book (rules.md §5 and §8, ADR 0002 §6 and §8). A code's
 * first digit is its class (1 asset, 2 liability, 4 revenue, 5 expense), the second its book
 * (1 merchant, 2 bank, 3 Tayser), so a code is unique across charts. Accounts 1291/2291 are the
 * bank's memorandum pair that tracks installments in arrears without moving customer money; 1201
 * is the cash its branches take over the counter for installments (B-5.3).
 */
enum LedgerAccountCode: string
{
    // Merchant book.
    case MerchantCashOnHand = '1101';
    case MerchantBankAccount = '1102';
    case CustomerReceivables = '1111';
    case OverdueCustomerReceivables = '1112';
    case ReceivableFromBank = '1113';
    case CashWithDrivers = '1114';
    case ReceivableFromDrivers = '1115';
    case UnearnedSales = '2111';
    case AccruedTayserShare = '2112';
    case TayserSharePayable = '2113';
    case InstallmentSales = '4111';
    case CashSales = '4112';
    case TayserShareExpense = '5111';
    case DriverCashDifferences = '5112';
    case MerchantRounding = '5119';

    // Bank book.
    case BranchCash = '1201';
    case InstallmentsInArrears = '1291';
    case CustomerAccounts = '2201';
    case DeductionClearing = '2202';
    case PayableToMerchants = '2203';
    case ArrearsContra = '2291';
    case BankRounding = '5219';

    // Tayser book.
    case TayserCashAndBank = '1301';
    case UnbilledShareReceivable = '1311';
    case ReceivableFromMerchants = '1312';
    case InstallmentShareRevenue = '4311';
    case CashShareRevenue = '4312';
    case TayserRounding = '4319';

    public function bookType(): OrganizationType
    {
        return match ($this->value[1]) {
            '1' => OrganizationType::Merchant,
            '2' => OrganizationType::Bank,
            default => OrganizationType::Tayser,
        };
    }

    public function type(): LedgerAccountType
    {
        return match ($this->value[0]) {
            '1' => LedgerAccountType::Asset,
            '2' => LedgerAccountType::Liability,
            '4' => LedgerAccountType::Revenue,
            default => LedgerAccountType::Expense,
        };
    }

    /**
     * The account's name in the given locale (lang/{ar,en}/ledger.php).
     */
    public function label(?string $locale = null): string
    {
        return __("ledger.accounts.{$this->value}", locale: $locale);
    }

    /**
     * The chart of accounts of one book type, in code order.
     *
     * @return list<self>
     */
    public static function chartFor(OrganizationType $bookType): array
    {
        return array_values(array_filter(self::cases(), fn (self $code): bool => $code->bookType() === $bookType));
    }
}
