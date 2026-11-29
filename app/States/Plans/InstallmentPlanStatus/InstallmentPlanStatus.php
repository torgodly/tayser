<?php

declare(strict_types=1);

namespace App\States\Plans\InstallmentPlanStatus;

use App\Models\InstallmentPlan;
use Spatie\ModelStates\State;
use Spatie\ModelStates\StateConfig;

/**
 * An installment plan (docs/domain.md §5): active from delivery until its last installment is
 * collected (GS14-01), or cancelled.
 *
 * @extends State<InstallmentPlan>
 */
abstract class InstallmentPlanStatus extends State
{
    public static function config(): StateConfig
    {
        return parent::config()
            ->default(Active::class)
            ->allowTransition(Active::class, Completed::class)
            ->allowTransition(Active::class, Cancelled::class);
    }

    public function label(): string
    {
        return (string) __('collections.enums.installment_plan_status.'.$this->getValue());
    }
}
