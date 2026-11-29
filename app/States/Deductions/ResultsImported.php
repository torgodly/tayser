<?php

declare(strict_types=1);

namespace App\States\Deductions;

/**
 * Results arrived from the API, a results file or the officer's marks (B-5.2).
 */
final class ResultsImported extends DeductionBatchStatus
{
    public static string $name = 'results_imported';
}
