<?php

declare(strict_types=1);

namespace App\Data\Billing;

use App\Enums\Billing\MonthCloseTaskType;
use Carbon\CarbonImmutable;

/**
 * The accounting assistant's view of one store and month (rules.md R8.5, MW-7.5): its alerts and
 * the month-close checklist (each task done or not).
 */
final readonly class AccountingAssistantReport
{
    /**
     * @param  list<AssistantAlert>  $alerts
     * @param  array<string, bool>  $checklist  done per MonthCloseTaskType value, in checklist order
     */
    public function __construct(
        public CarbonImmutable $month,
        public array $alerts,
        public array $checklist,
    ) {}

    public function isDone(MonthCloseTaskType $task): bool
    {
        return $this->checklist[$task->value] ?? false;
    }

    public function canClose(): bool
    {
        return ! in_array(false, $this->checklist, true);
    }
}
