<?php

declare(strict_types=1);

namespace App\Data\LimitIncrease;

use App\States\LimitIncrease\LimitIncreaseStatus;
use InvalidArgumentException;

/**
 * Filters for the store's list (MW-8.0: open or closed, one status) and the bank's queue (B-4.0 tabs
 * by status): a status, open or closed only, search by reference or customer name, page size.
 */
final readonly class LimitIncreaseListCriteria
{
    public const int MAX_PER_PAGE = 100;

    public function __construct(
        public ?string $status = null,
        public ?bool $open = null,
        public ?string $search = null,
        public int $perPage = 20,
    ) {
        if ($status !== null && ! in_array($status, LimitIncreaseStatus::getStateMapping()->keys()->all(), true)) {
            throw new InvalidArgumentException("[{$status}] is not a limit-increase status.");
        }

        if ($perPage < 1 || $perPage > self::MAX_PER_PAGE) {
            throw new InvalidArgumentException('A page holds 1 to 100 requests.');
        }
    }

    public function searchTerm(): ?string
    {
        $term = $this->search === null ? '' : trim($this->search);

        return $term === '' ? null : $term;
    }
}
