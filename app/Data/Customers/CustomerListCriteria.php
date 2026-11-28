<?php

declare(strict_types=1);

namespace App\Data\Customers;

use App\Models\Bank;
use App\States\Customers\CustomerStatus;
use InvalidArgumentException;

/**
 * Filters for the customers list (B-3.0 for a bank, A-2.0 for Tayser): status tab, search by name,
 * phone or national ID, a bank (Tayser only), and page size.
 */
final readonly class CustomerListCriteria
{
    public const int MAX_PER_PAGE = 100;

    public function __construct(
        public ?string $status = null,
        public ?string $search = null,
        public ?Bank $bank = null,
        public int $perPage = 20,
    ) {
        if ($status !== null && ! in_array($status, CustomerStatus::getStateMapping()->keys()->all(), true)) {
            throw new InvalidArgumentException("[{$status}] is not a customer status.");
        }

        if ($perPage < 1 || $perPage > self::MAX_PER_PAGE) {
            throw new InvalidArgumentException('A page holds 1 to 100 customers.');
        }
    }
}
