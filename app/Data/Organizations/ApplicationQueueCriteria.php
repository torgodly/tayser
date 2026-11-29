<?php

declare(strict_types=1);

namespace App\Data\Organizations;

use App\States\Organizations\MissingInfo;
use App\States\Organizations\Submitted;
use InvalidArgumentException;

/**
 * Filters of Tayser's application queue (A-3.0 «طلبات انضمام»): by default the applications waiting
 * for operations or for the applicant, oldest deadline first.
 */
final readonly class ApplicationQueueCriteria
{
    public const array QUEUE_STATUSES = ['submitted', 'missing_info', 'approved', 'rejected', 'activated'];

    /**
     * @param  list<string>|null  $statuses
     */
    public function __construct(public ?array $statuses = null, public ?string $search = null, public int $perPage = 25)
    {
        if ($perPage < 1 || $perPage > 100 || array_diff($statuses ?? [], self::QUEUE_STATUSES) !== []) {
            throw new InvalidArgumentException('Unknown status or page size out of range.');
        }
    }

    /**
     * @return list<string>
     */
    public function statuses(): array
    {
        return $this->statuses ?? [Submitted::$name, MissingInfo::$name];
    }
}
