<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * A posted journal entry is never updated or deleted, whatever code path tries (ADR 0002 §8,
     * domain.md §8.8): the same database triggers as the audit log, on PostgreSQL and SQLite.
     */
    public function up(): void
    {
        match (DB::getDriverName()) {
            'pgsql' => DB::unprepared(<<<'SQL'
                CREATE OR REPLACE FUNCTION journal_append_only() RETURNS trigger AS $$
                BEGIN
                    RAISE EXCEPTION 'the journal is append-only (%)', TG_TABLE_NAME;
                END;
                $$ LANGUAGE plpgsql;

                CREATE TRIGGER journal_entries_append_only
                    BEFORE UPDATE OR DELETE OR TRUNCATE ON journal_entries
                    FOR EACH STATEMENT EXECUTE FUNCTION journal_append_only();

                CREATE TRIGGER journal_lines_append_only
                    BEFORE UPDATE OR DELETE OR TRUNCATE ON journal_lines
                    FOR EACH STATEMENT EXECUTE FUNCTION journal_append_only();
                SQL),
            'sqlite' => DB::unprepared(<<<'SQL'
                CREATE TRIGGER journal_entries_no_update BEFORE UPDATE ON journal_entries
                BEGIN SELECT RAISE(ABORT, 'journal_entries is append-only'); END;
                CREATE TRIGGER journal_entries_no_delete BEFORE DELETE ON journal_entries
                BEGIN SELECT RAISE(ABORT, 'journal_entries is append-only'); END;
                CREATE TRIGGER journal_lines_no_update BEFORE UPDATE ON journal_lines
                BEGIN SELECT RAISE(ABORT, 'journal_lines is append-only'); END;
                CREATE TRIGGER journal_lines_no_delete BEFORE DELETE ON journal_lines
                BEGIN SELECT RAISE(ABORT, 'journal_lines is append-only'); END;
                SQL),
            default => null,
        };
    }

    public function down(): void
    {
        match (DB::getDriverName()) {
            'pgsql' => DB::unprepared(<<<'SQL'
                DROP TRIGGER IF EXISTS journal_lines_append_only ON journal_lines;
                DROP TRIGGER IF EXISTS journal_entries_append_only ON journal_entries;
                DROP FUNCTION IF EXISTS journal_append_only();
                SQL),
            'sqlite' => DB::unprepared(<<<'SQL'
                DROP TRIGGER IF EXISTS journal_entries_no_update;
                DROP TRIGGER IF EXISTS journal_entries_no_delete;
                DROP TRIGGER IF EXISTS journal_lines_no_update;
                DROP TRIGGER IF EXISTS journal_lines_no_delete;
                SQL),
            default => null,
        };
    }
};
