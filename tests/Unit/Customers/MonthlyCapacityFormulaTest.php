<?php

declare(strict_types=1);

use App\Enums\Organizations\BankLimitPolicy;
use App\Models\Bank;
use App\Support\Customers\MonthlyCapacityFormula;
use App\Support\Money\Lyd;

function formulaBank(BankLimitPolicy $policy, int $baseBps = 3300): Bank
{
    return (new Bank)->forceFill(['limit_policy' => $policy, 'base_ratio_bps' => $baseBps]);
}

it('computes salary × ratio − existing deductions, rounding down to the dirham', function (string $salary, string $existing, BankLimitPolicy $policy, ?int $customerBps, string $expected): void {
    $limit = MonthlyCapacityFormula::forBank(formulaBank($policy), Lyd::of($salary), Lyd::of($existing), $customerBps);

    expect($limit->toDecimalString())->toBe($expected);
})->with([
    'ADR 0002 example' => ['2400', '380', BankLimitPolicy::FixedRatio, null, '412.000'],
    'B-2.1 with installments' => ['3100', '200', BankLimitPolicy::FixedRatio, null, '823.000'],
    'B-2.1 half dinar' => ['2750', '0', BankLimitPolicy::FixedRatio, null, '907.500'],
    'rounds down' => ['2400.01', '0', BankLimitPolicy::FixedRatio, null, '792.003'],
    'no limit' => ['2400', '380', BankLimitPolicy::None, 5000, '2020.000'],
    'bank decides, customer ratio' => ['2400', '0', BankLimitPolicy::BankDecides, 4000, '960.000'],
    'bank decides, default ratio' => ['2400', '0', BankLimitPolicy::BankDecides, null, '792.000'],
    'never negative' => ['1000', '500', BankLimitPolicy::FixedRatio, null, '0.000'],
]);
