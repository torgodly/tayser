<?php

declare(strict_types=1);

namespace App\Data\Activation;

use App\Enums\Activation\MatchOutcome;
use App\States\Activation\ActivationStatus;
use InvalidArgumentException;

/**
 * Filters for the activation requests list (B-2.0): status tab, match result, search by request
 * number or customer name, only mine, and page size.
 */
final readonly class ActivationListCriteria
{
    public const int MAX_PER_PAGE = 100;

    public function __construct(
        public ?string $status = null,
        public ?MatchOutcome $outcome = null,
        public ?string $search = null,
        public bool $onlyMine = false,
        public int $perPage = 20,
    ) {
        if ($status !== null && ! in_array($status, ActivationStatus::getStateMapping()->keys()->all(), true)) {
            throw new InvalidArgumentException("[{$status}] is not an activation status.");
        }

        if ($perPage < 1 || $perPage > self::MAX_PER_PAGE) {
            throw new InvalidArgumentException('A page holds 1 to 100 requests.');
        }
    }
}
