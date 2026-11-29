<?php

declare(strict_types=1);

namespace App\Models\Contracts;

use App\Models\OrderItem;

/**
 * An installment the bank collected and transferred, as a share-accrual source (rules.md R5.1).
 * The Plans domain's installment model implements it, so the merchant's profit and loss (MW-7.4)
 * can trace collected revenue to the order line, its product, category and cost price.
 */
interface CollectedInstallment
{
    /**
     * The relationship path from the installment to its order line, used to eager load a page of
     * installments with their lines, products and categories in a few queries (no N+1).
     */
    public static function orderItemPath(): string;

    public function collectedOrderItem(): ?OrderItem;
}
