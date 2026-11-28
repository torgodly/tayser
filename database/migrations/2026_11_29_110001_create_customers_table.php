<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Customers of the app (not staff users, ADR 0001 §2). The national ID and account number are
     * encrypted; the national ID's keyed hash is the lookup key. Amounts are dirham.
     */
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('bank_id')->nullable()->constrained('banks')->restrictOnDelete();
            $table->string('name', 120);
            $table->string('phone', 20)->unique();
            $table->text('national_id');
            $table->char('national_id_hash', 64)->unique();
            $table->text('account_number')->nullable();
            $table->string('employer', 160)->nullable();
            $table->string('sector', 80)->nullable();
            $table->rawColumn('declared_salary_amount', 'bigint check (declared_salary_amount >= 0)')->nullable();
            $table->rawColumn('bank_salary_amount', 'bigint check (bank_salary_amount >= 0)')->nullable();
            $table->rawColumn('existing_deductions_amount', 'bigint check (existing_deductions_amount >= 0)')->default(0);
            $table->rawColumn('limit_ratio_bps', 'integer check (limit_ratio_bps between 0 and 10000)')->nullable();
            $table->rawColumn('available_amount', 'bigint check (available_amount >= 0)')->nullable();
            $table->string('status', 24)->default('registered');
            $table->dateTimeTz('activated_at')->nullable();
            $table->foreignId('activated_by_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('suspension_reason', 24)->nullable();
            $table->string('suspension_note', 500)->nullable();
            $table->dateTimeTz('suspended_at')->nullable();
            $table->foreignId('suspended_by_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTimeTz('salary_transferred_at')->nullable();
            $table->dateTimeTz('failure_flagged_at')->nullable();
            $table->string('purchase_blocked_reason', 32)->nullable();
            $table->timestampsTz();

            $table->index(['bank_id', 'status', 'created_at']);
            $table->index(['status', 'created_at']);
            $table->index('activated_by_id');
            $table->index('suspended_by_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
