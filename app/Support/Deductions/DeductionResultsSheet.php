<?php

declare(strict_types=1);

namespace App\Support\Deductions;

use Maatwebsite\Excel\Concerns\ToArray;
use Maatwebsite\Excel\Concerns\WithCalculatedFormulas;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Reads a bank's results file as rows keyed by the template's heading row.
 */
final class DeductionResultsSheet implements ToArray, WithCalculatedFormulas, WithHeadingRow
{
    /**
     * @param  array<int, array<string, mixed>>  $array
     */
    public function array(array $array): void
    {
        // Rows are read with Excel::toArray(); nothing to do per chunk.
    }
}
