<?php

declare(strict_types=1);

namespace App\States\Deductions;

use App\Models\DeductionBatch;
use Spatie\ModelStates\State;
use Spatie\ModelStates\StateConfig;

/**
 * A deduction batch (docs/domain.md §5, B-5.1, B-5.2): draft → exported → results_imported →
 * reconciled → approved → closed. Another results file may arrive after reconciling, which sends
 * the batch back to results_imported.
 *
 * @extends State<DeductionBatch>
 */
abstract class DeductionBatchStatus extends State
{
    public static function config(): StateConfig
    {
        return parent::config()
            ->default(Draft::class)
            ->allowTransition(Draft::class, Exported::class)
            ->allowTransition([Exported::class, Reconciled::class], ResultsImported::class)
            ->allowTransition(ResultsImported::class, Reconciled::class)
            ->allowTransition(Reconciled::class, Approved::class)
            ->allowTransition(Approved::class, Closed::class);
    }

    public function label(): string
    {
        return (string) __('collections.enums.deduction_batch_status.'.$this->getValue());
    }

    /**
     * The bank has the batch and results may still arrive or be marked.
     */
    public function acceptsResults(): bool
    {
        return $this instanceof Exported || $this instanceof ResultsImported || $this instanceof Reconciled;
    }

    public function isSettled(): bool
    {
        return $this instanceof Approved || $this instanceof Closed;
    }

    /**
     * @return list<string>
     */
    public static function unsettledValues(): array
    {
        return [Draft::$name, Exported::$name, ResultsImported::$name, Reconciled::$name];
    }
}
