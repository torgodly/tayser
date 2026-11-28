<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    /**
     * Platform policy defaults (docs/domain.md §7): cash purchases off until approved,
     * dunning reminder after 7 days and installment-selling suspension after 30 days.
     */
    public function up(): void
    {
        $this->migrator->add('platform.cash_purchase_mode', 'off');
        $this->migrator->add('platform.dunning_reminder_days', 7);
        $this->migrator->add('platform.dunning_suspend_days', 30);
    }
};
