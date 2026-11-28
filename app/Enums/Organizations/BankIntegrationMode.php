<?php

declare(strict_types=1);

namespace App\Enums\Organizations;

/**
 * How a bank exchanges deduction data: manual Excel files or an API.
 */
enum BankIntegrationMode: string
{
    case Manual = 'manual';
    case Api = 'api';
}
