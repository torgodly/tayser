<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    /**
     * Operations defaults (owner decision 2026-12-05, ADR 0006): the customer confirms a partial
     * acceptance before preparation, 4-digit pickup codes, and sellers answer orders and see
     * prices as Figma draws them.
     */
    public function up(): void
    {
        $this->migrator->add('operations.prepare_before_customer_confirms', false);
        $this->migrator->add('operations.pickup_code_length', 4);
        $this->migrator->add('operations.sellers_respond_to_orders', true);
        $this->migrator->add('operations.sellers_see_product_prices', true);
    }
};
