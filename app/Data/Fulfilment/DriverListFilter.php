<?php

declare(strict_types=1);

namespace App\Data\Fulfilment;

use App\Enums\Fulfilment\DriverStatus;
use App\Models\Branch;

/**
 * The driver registry's filters (MW-4.4): status, branch, and a search by name or phone.
 */
final readonly class DriverListFilter
{
    public function __construct(
        public ?DriverStatus $status = null,
        public ?Branch $branch = null,
        public ?string $search = null,
        public int $perPage = 20,
    ) {}
}
