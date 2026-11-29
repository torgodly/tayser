<?php

declare(strict_types=1);

namespace App\Enums\Billing;

/**
 * How a merchant paid Tayser's share (rules.md R5.5, MW-7.2): a bank transfer, a cheque, cash, or
 * the auto-debit from the monthly installment transfer. Only the auto-debit job uses `auto_debit`.
 */
enum PaymentMethod: string
{
    case Transfer = 'transfer';
    case Cheque = 'cheque';
    case Cash = 'cash';
    case AutoDebit = 'auto_debit';

    public function label(?string $locale = null): string
    {
        return __('billing.enums.payment_method.'.$this->value, [], $locale);
    }

    /**
     * Cash leaves the merchant's till, every other method its bank account (LedgerPostings).
     */
    public function isCash(): bool
    {
        return $this === self::Cash;
    }

    /**
     * The methods a person may record or report; auto-debit payments come only from the bank.
     *
     * @return list<self>
     */
    public static function manual(): array
    {
        return [self::Transfer, self::Cheque, self::Cash];
    }
}
