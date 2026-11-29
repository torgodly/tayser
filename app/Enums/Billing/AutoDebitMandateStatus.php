<?php

declare(strict_types=1);

namespace App\Enums\Billing;

/**
 * An auto-debit mandate is active until the owner stops it (MW-7.2 «يمكنك الإيقاف متى شئت»).
 */
enum AutoDebitMandateStatus: string
{
    case Active = 'active';
    case Stopped = 'stopped';

    public function label(?string $locale = null): string
    {
        return __('billing.enums.auto_debit_mandate_status.'.$this->value, [], $locale);
    }
}
