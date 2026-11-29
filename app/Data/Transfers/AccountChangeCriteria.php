<?php

declare(strict_types=1);

namespace App\Data\Transfers;

use App\States\Transfers\AccountChangeStatus;
use App\States\Transfers\Active;
use App\States\Transfers\Rejected;
use InvalidArgumentException;

/**
 * Filters of the account-change queue (B-6.2 tabs «بانتظار تأكيدك · عند تيسير · مؤكدة · مرفوضة»);
 * without a status each portal sees the requests waiting for it first.
 */
final readonly class AccountChangeCriteria
{
    public function __construct(public ?string $status = null, public int $perPage = 25)
    {
        $known = [...AccountChangeStatus::openValues(), Active::$name, Rejected::$name];

        if ($perPage < 1 || $perPage > 100 || ($status !== null && ! in_array($status, $known, true))) {
            throw new InvalidArgumentException('Unknown status or page size out of range.');
        }
    }
}
