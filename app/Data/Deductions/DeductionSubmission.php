<?php

declare(strict_types=1);

namespace App\Data\Deductions;

/**
 * What the gateway returned for a submitted batch: the stored deduction file (manual mode) and the
 * per-installment results the bank answered at once (API mode).
 */
final readonly class DeductionSubmission
{
    /**
     * @param  list<ReportedDeduction>  $results
     */
    public function __construct(public ?string $filePath = null, public array $results = []) {}
}
