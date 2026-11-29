<?php

declare(strict_types=1);

namespace App\Support\Deductions;

/**
 * The columns of the deduction file Tayser sends a manual bank and of the results file it sends
 * back (B-5.1 template: account, installment, amount deducted, date). The bank fills the last three
 * columns of the same file. A results file without the required columns is refused whole (B5-04).
 */
final class DeductionFileColumns
{
    public const string INSTALLMENT = 'installment_reference';

    public const string ACCOUNT = 'account_number';

    public const string CUSTOMER = 'customer_name';

    public const string AMOUNT = 'amount';

    public const string MERCHANT = 'beneficiary_merchant';

    public const string DUE_ON = 'deduction_date';

    public const string DEDUCTED_AMOUNT = 'deducted_amount';

    public const string DEDUCTED_ON = 'deducted_on';

    public const string REASON = 'failure_reason';

    /** @var list<string> */
    public const array EXPORTED = [
        self::INSTALLMENT, self::ACCOUNT, self::CUSTOMER, self::AMOUNT, self::MERCHANT, self::DUE_ON,
        self::DEDUCTED_AMOUNT, self::DEDUCTED_ON, self::REASON,
    ];

    /** @var list<string> */
    public const array REQUIRED = [self::INSTALLMENT, self::ACCOUNT, self::DEDUCTED_AMOUNT];

    /**
     * A spreadsheet cell as text: numbers arrive as int or float and are written out exactly.
     */
    public static function text(mixed $cell): string
    {
        return match (true) {
            is_int($cell) => (string) $cell,
            is_float($cell) => rtrim(rtrim(sprintf('%.3F', $cell), '0'), '.'),
            is_string($cell) => trim($cell),
            default => '',
        };
    }
}
