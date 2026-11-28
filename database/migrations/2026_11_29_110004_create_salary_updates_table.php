<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A new salary reported by the customer or the bank's salary file, confirmed or rejected by the
     * bank (GS11-01, B-3.2). Amounts are dirham.
     */
    public function up(): void
    {
        Schema::create('salary_updates', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->string('source', 16);
            $table->string('status', 16)->default('pending');
            $table->rawColumn('previous_salary_amount', 'bigint check (previous_salary_amount >= 0)')->nullable();
            $table->rawColumn('new_salary_amount', 'bigint check (new_salary_amount >= 0)');
            $table->rawColumn('confirmed_salary_amount', 'bigint check (confirmed_salary_amount >= 0)')->nullable();
            $table->rawColumn('previous_available_amount', 'bigint check (previous_available_amount >= 0)')->nullable();
            $table->rawColumn('new_available_amount', 'bigint check (new_available_amount >= 0)')->nullable();
            $table->foreignId('decided_by_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTimeTz('decided_at')->nullable();
            $table->string('decision_reason', 500)->nullable();
            $table->timestampsTz();

            $table->index(['customer_id', 'created_at']);
            $table->index(['status', 'created_at']);
            $table->index('decided_by_id');
        });

        // One pending update per customer.
        DB::statement("create unique index salary_updates_one_pending_unique on salary_updates (customer_id) where status = 'pending'");
    }

    public function down(): void
    {
        Schema::dropIfExists('salary_updates');
    }
};
