<?php

declare(strict_types=1);

namespace App\Support\LimitIncrease;

use App\Models\Customer;
use App\Support\Customers\MonthlyCapacityFormula;
use App\Support\Money\Lyd;
use App\Support\Money\Rate;

/**
 * The deduction ratio before and after a limit increase (B-4.1, B-4.3). The ratio covers every
 * monthly deduction on the salary: the monthly limit is salary × ratio − deductions elsewhere, so
 * raising the limit by X raises the salary portion by X. Worked example (B-4.1): salary 3,000.00,
 * 33% → 990.00; +750.00 → 1,740.00 = 58%. The new ratio is rounded up to the basis point, so the
 * granted limit never falls short of the approved increase. Integer arithmetic only.
 */
final class LimitIncreaseMath
{
    public const int WHOLE_SALARY_BPS = 10_000;

    /**
     * The ratio the customer's limit is computed with today (their own or the bank's base).
     */
    public static function currentRatioBps(Customer $customer): int
    {
        $bank = $customer->bank;

        return $bank === null ? 0 : MonthlyCapacityFormula::ratioFor($bank, $customer->limit_ratio_bps)
            ->fraction()->multipliedBy(self::WHOLE_SALARY_BPS)->toBigInteger()->toInt();
    }

    /**
     * The ratio the customer would need for the limit to grow by the increase.
     */
    public static function ratioAfterBps(Customer $customer, Lyd $increase): int
    {
        $salary = self::salaryDirham($customer);
        $needed = self::salaryPortion($customer, self::currentRatioBps($customer))->plus($increase)->dirham();

        return $salary === 0 ? PHP_INT_MAX : intdiv($needed * self::WHOLE_SALARY_BPS + $salary - 1, $salary);
    }

    /**
     * The monthly limit at a ratio: salary × ratio − deductions on the account elsewhere.
     */
    public static function limitAt(Customer $customer, int $ratioBps): Lyd
    {
        $salary = $customer->bankSalary() ?? Lyd::zero();

        return MonthlyCapacityFormula::monthlyLimit($salary, Rate::ofBasisPoints(min($ratioBps, self::WHOLE_SALARY_BPS)), $customer->existingDeductions());
    }

    /**
     * The largest increase an officer may approve alone: up to the bank's officer ratio (B-1.2).
     */
    public static function officerMaxIncrease(Customer $customer, int $officerRatioBps): Lyd
    {
        $headroom = self::salaryPortion($customer, $officerRatioBps)->minus(self::salaryPortion($customer, self::currentRatioBps($customer)));

        return $headroom->isNegative() ? Lyd::zero() : $headroom;
    }

    private static function salaryPortion(Customer $customer, int $ratioBps): Lyd
    {
        return ($customer->bankSalary() ?? Lyd::zero())->portion(Rate::ofBasisPoints(min($ratioBps, self::WHOLE_SALARY_BPS)));
    }

    private static function salaryDirham(Customer $customer): int
    {
        return $customer->bank_salary_amount ?? 0;
    }
}
