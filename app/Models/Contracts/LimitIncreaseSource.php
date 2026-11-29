<?php

declare(strict_types=1);

namespace App\Models\Contracts;

use App\Models\Customer;

/**
 * The sale a limit increase is asked for: an in-store sale session or an order that went over the
 * customer's limit (MW-8.1 «سلة TS-10482 · تجاوزت المتاح»). The Orders domain's SaleSession and
 * Order implement it; the request links to it by morph.
 */
interface LimitIncreaseSource
{
    /**
     * The store the sale belongs to.
     */
    public function limitIncreaseMerchantId(): int;

    /**
     * Whether the sale is for this customer.
     */
    public function isForCustomer(Customer $customer): bool;

    /**
     * The reference the merchant knows the sale by (e.g. `TS-10482`).
     */
    public function limitIncreaseReference(): string;
}
