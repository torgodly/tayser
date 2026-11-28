<?php

declare(strict_types=1);

namespace App\Enums\Ledger;

/**
 * How a sale is paid: on installments (share p/(1+p) per transferred installment) or in cash
 * (share (p/2)/(1+p/2) at delivery), ADR 0002 §6.
 */
enum SaleType: string
{
    case Installment = 'installment';
    case Cash = 'cash';

    public function label(): string
    {
        return __("ledger.sale_types.{$this->value}");
    }
}
