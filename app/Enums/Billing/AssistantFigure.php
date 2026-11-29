<?php

declare(strict_types=1);

namespace App\Enums\Billing;

/**
 * The figures the accounting assistant explains by their journal lines (MW-7.5 «أسئلة جاهزة»,
 * R8.5 «تسأله عن أي رقم ويرد بالمصدر»): the month's share as accrued, as invoiced, what was paid,
 * and what is still owed.
 */
enum AssistantFigure: string
{
    case Due = 'due';
    case Invoiced = 'invoiced';
    case Paid = 'paid';
    case Outstanding = 'outstanding';

    public function question(?string $locale = null): string
    {
        return __('billing.enums.assistant_figure.'.$this->value, [], $locale);
    }
}
