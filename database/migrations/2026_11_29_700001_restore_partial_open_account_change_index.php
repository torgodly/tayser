<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * "One open account change per merchant" must stay a partial index. On SQLite, adding
     * `otp_challenge_id` (2026_11_29_600000) rebuilt the table and recreated the index without its
     * WHERE clause, so a merchant whose onboarding account was confirmed could never request a change
     * (found by the GS9 journey). Recreating it is a no-op in effect on PostgreSQL.
     */
    public function up(): void
    {
        DB::statement('drop index account_change_requests_one_open_unique');
        DB::statement("create unique index account_change_requests_one_open_unique on account_change_requests (merchant_id) where status in ('pending_otp', 'tayser_review', 'bank_confirming')");
    }

    public function down(): void
    {
        // The partial index is the intended schema; nothing to undo.
    }
};
