<?php

declare(strict_types=1);

namespace App\States\Deductions;

/**
 * Sent to the bank: the API call was made or the Excel file is ready (B-5.1).
 */
final class Exported extends DeductionBatchStatus
{
    public static string $name = 'exported';
}
