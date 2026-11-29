<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Indexes for the real list queries (the customer feed by status and publication date, the
     * merchant list by last update, a stock reference's movements) and a database check that a
     * store's minimum installment is not above its maximum (ADR 0006, Catalog QA fixes).
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->index(['status', 'published_at']);
            $table->index(['merchant_id', 'updated_at']);
        });

        Schema::table('stock_movements', function (Blueprint $table): void {
            $table->index(['branch_stock_id', 'reference']);
        });

        match (DB::getDriverName()) {
            'pgsql' => DB::statement('alter table merchants add constraint merchants_installment_bounds_check '
                .'check (min_installment_amount is null or max_installment_amount is null or min_installment_amount <= max_installment_amount)'),
            'sqlite' => DB::unprepared(<<<'SQL'
                CREATE TRIGGER merchants_installment_bounds_insert BEFORE INSERT ON merchants
                WHEN NEW.min_installment_amount IS NOT NULL AND NEW.max_installment_amount IS NOT NULL AND NEW.min_installment_amount > NEW.max_installment_amount
                BEGIN SELECT RAISE(ABORT, 'merchants_installment_bounds_check'); END;
                CREATE TRIGGER merchants_installment_bounds_update BEFORE UPDATE ON merchants
                WHEN NEW.min_installment_amount IS NOT NULL AND NEW.max_installment_amount IS NOT NULL AND NEW.min_installment_amount > NEW.max_installment_amount
                BEGIN SELECT RAISE(ABORT, 'merchants_installment_bounds_check'); END;
                SQL),
            default => null,
        };
    }

    public function down(): void
    {
        match (DB::getDriverName()) {
            'pgsql' => DB::statement('alter table merchants drop constraint if exists merchants_installment_bounds_check'),
            'sqlite' => DB::unprepared(<<<'SQL'
                DROP TRIGGER IF EXISTS merchants_installment_bounds_insert;
                DROP TRIGGER IF EXISTS merchants_installment_bounds_update;
                SQL),
            default => null,
        };

        Schema::table('stock_movements', function (Blueprint $table): void {
            $table->dropIndex(['branch_stock_id', 'reference']);
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->dropIndex(['status', 'published_at']);
            $table->dropIndex(['merchant_id', 'updated_at']);
        });
    }
};
