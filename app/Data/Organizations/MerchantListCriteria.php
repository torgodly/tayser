<?php

declare(strict_types=1);

namespace App\Data\Organizations;

use App\Enums\Organizations\MerchantStatus;

/**
 * Filters of Tayser's merchant list (A-3.0): status, city and a name or register search.
 */
final readonly class MerchantListCriteria
{
    public function __construct(
        public ?MerchantStatus $status = null,
        public ?string $city = null,
        public ?string $search = null,
        public int $perPage = 25,
    ) {}
}
