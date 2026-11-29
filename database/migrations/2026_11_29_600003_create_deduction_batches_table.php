<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A bank's deduction run for one month and attempt (B-5.0, B-5.1): attempt 1 on the deduction
     * day, attempt 2 on the retry day for the month's failures. Sent through the bank's gateway
     * (an API call or an Excel file), reconciled, then approved by the bank.
     */
    public function up(): void
    {
        Schema::create('deduction_batches', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('reference', 24)->unique();
            $table->foreignId('bank_id')->constrained('banks')->restrictOnDelete();
            $table->date('month');
            $table->unsignedTinyInteger('attempt_no');
            $table->string('method', 16);
            $table->string('status', 24)->default('draft');
            $table->unsignedInteger('expected_count')->default(0);
            $table->rawColumn('expected_amount', 'bigint check (expected_amount >= 0)')->default(0);
            $table->unsignedInteger('succeeded_count')->default(0);
            $table->rawColumn('succeeded_amount', 'bigint check (succeeded_amount >= 0)')->default(0);
            $table->unsignedInteger('failed_count')->default(0);
            $table->rawColumn('failed_amount', 'bigint check (failed_amount >= 0)')->default(0);
            $table->string('export_path', 255)->nullable();
            $table->dateTimeTz('exported_at')->nullable();
            $table->string('result_path', 255)->nullable();
            $table->foreignId('imported_by_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTimeTz('results_imported_at')->nullable();
            $table->dateTimeTz('reconciled_at')->nullable();
            $table->foreignId('approved_by_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTimeTz('approved_at')->nullable();
            $table->dateTimeTz('closed_at')->nullable();
            $table->dateTimeTz('integration_down_at')->nullable();
            $table->dateTimeTz('reminded_at')->nullable();
            $table->timestampsTz();

            $table->unique(['bank_id', 'month', 'attempt_no']);
            $table->index(['status', 'exported_at']);
            $table->index('imported_by_id');
            $table->index('approved_by_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deduction_batches');
    }
};
