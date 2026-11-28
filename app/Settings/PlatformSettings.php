<?php

declare(strict_types=1);

namespace App\Settings;

use App\Enums\Governance\CashPurchaseMode;
use Spatie\LaravelSettings\Settings;

/**
 * Platform-wide policies (docs/domain.md §7). Changes go through maker-checker approval;
 * only the emergency cash stop applies immediately (ADR 0003 §2).
 */
class PlatformSettings extends Settings
{
    public CashPurchaseMode $cash_purchase_mode;

    public int $dunning_reminder_days;

    public int $dunning_suspend_days;

    public static function group(): string
    {
        return 'platform';
    }
}
