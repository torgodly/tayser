<?php

declare(strict_types=1);

namespace App\Enums\Deductions;

/**
 * Where an attempt's result came from: the bank's API, an imported results file, or the officer
 * marking it in the dashboard one by one or in bulk (R3.2).
 */
enum AttemptSource: string
{
    case Api = 'api';
    case File = 'file';
    case Manual = 'manual';
}
