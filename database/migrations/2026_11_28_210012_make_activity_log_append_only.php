<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * The audit log is append-only at the database level (ADR 0003 §3): any UPDATE or DELETE on
     * activity_log fails, whatever code path issues it. PostgreSQL in production; SQLite too, so
     * the test suite proves it.
     */
    public function up(): void
    {
        match (DB::getDriverName()) {
            'pgsql' => $this->postgres(),
            'sqlite' => $this->sqlite(),
            default => null,
        };
    }

    public function down(): void
    {
        match (DB::getDriverName()) {
            'pgsql' => DB::unprepared(<<<'SQL'
                DROP TRIGGER IF EXISTS activity_log_append_only ON activity_log;
                DROP FUNCTION IF EXISTS activity_log_append_only();
                SQL),
            'sqlite' => DB::unprepared(<<<'SQL'
                DROP TRIGGER IF EXISTS activity_log_no_update;
                DROP TRIGGER IF EXISTS activity_log_no_delete;
                SQL),
            default => null,
        };
    }

    private function postgres(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION activity_log_append_only() RETURNS trigger AS $$
            BEGIN
                RAISE EXCEPTION 'activity_log is append-only';
            END;
            $$ LANGUAGE plpgsql;

            CREATE TRIGGER activity_log_append_only
                BEFORE UPDATE OR DELETE OR TRUNCATE ON activity_log
                FOR EACH STATEMENT EXECUTE FUNCTION activity_log_append_only();
            SQL);
    }

    private function sqlite(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TRIGGER activity_log_no_update BEFORE UPDATE ON activity_log
            BEGIN SELECT RAISE(ABORT, 'activity_log is append-only'); END;
            CREATE TRIGGER activity_log_no_delete BEFORE DELETE ON activity_log
            BEGIN SELECT RAISE(ABORT, 'activity_log is append-only'); END;
            SQL);
    }
};
