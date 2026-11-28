<?php

declare(strict_types=1);

namespace App\Support\Customers;

use App\Enums\Organizations\BankLimitPolicy;
use App\Models\Bank;
use App\Support\Money\Lyd;
use App\Support\Money\Rate;

/**
 * The monthly capacity the bank grants (docs/spec/rules.md R1.2, B-2.1 «المتاح الشهري للأقساط»):
 * approved salary × policy ratio − other deductions already on the account, never below zero.
 * Worked example (ADR 0002): 2,400.00 × 33% − 380.00 = 412.00.
 */
final class MonthlyCapacityFormula
{
    private const int WHOLE_SALARY_BPS = 10_000;

    /**
     * The ratio that applies to a customer: the whole salary without a limit, otherwise the
     * customer's own approved ratio (a bank decision or limit increase) or the bank's base ratio.
     */
    public static function ratioFor(Bank $bank, ?int $customerRatioBps): Rate
    {
        return Rate::ofBasisPoints(match ($bank->limit_policy) {
            BankLimitPolicy::None => self::WHOLE_SALARY_BPS,
            BankLimitPolicy::FixedRatio, BankLimitPolicy::BankDecides => $customerRatioBps ?? $bank->base_ratio_bps,
        });
    }

    public static function monthlyLimit(Lyd $salary, Rate $ratio, Lyd $existingDeductions): Lyd
    {
        $limit = $salary->portion($ratio)->minus($existingDeductions);

        return $limit->isNegative() ? Lyd::zero() : $limit;
    }

    public static function forBank(Bank $bank, Lyd $salary, Lyd $existingDeductions, ?int $customerRatioBps = null): Lyd
    {
        return self::monthlyLimit($salary, self::ratioFor($bank, $customerRatioBps), $existingDeductions);
    }
}
