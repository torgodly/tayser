<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * A flag waiting for its lift approval is now stored as `lift_requested` (the approval engine's
     * reject and cancel hooks set it back to `active`), so "one raised flag per customer and type"
     * covers both statuses.
     */
    public function up(): void
    {
        DB::statement('drop index risk_flags_one_active_unique');
        DB::statement("create unique index risk_flags_one_raised_unique on risk_flags (customer_id, type) where status <> 'lifted'");
    }

    public function down(): void
    {
        DB::statement('drop index risk_flags_one_raised_unique');
        DB::statement("create unique index risk_flags_one_active_unique on risk_flags (customer_id, type) where status = 'active'");
    }
};
