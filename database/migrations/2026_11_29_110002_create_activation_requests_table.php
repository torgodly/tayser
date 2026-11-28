<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Activation requests (B-2). The submitted snapshot and the bank's record hold the national ID,
     * so both are encrypted; the field-by-field result is plain JSON.
     */
    public function up(): void
    {
        Schema::create('activation_requests', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('reference', 16)->unique();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('bank_id')->constrained('banks')->restrictOnDelete();
            $table->text('submitted_data');
            $table->text('bank_record')->nullable();
            $table->json('field_matches');
            $table->string('match_outcome', 24);
            $table->boolean('salary_in_own_name')->default(true);
            $table->string('status', 24)->default('submitted');
            $table->foreignId('assigned_to_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTimeTz('assigned_at')->nullable();
            $table->dateTimeTz('due_at');
            $table->dateTimeTz('deadline_paused_at')->nullable();
            $table->dateTimeTz('escalated_at')->nullable();
            $table->rawColumn('approved_salary_amount', 'bigint check (approved_salary_amount >= 0)')->nullable();
            $table->rawColumn('available_amount', 'bigint check (available_amount >= 0)')->nullable();
            $table->string('rejection_reason', 24)->nullable();
            $table->string('rejection_note', 500)->nullable();
            $table->foreignId('decided_by_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTimeTz('decided_at')->nullable();
            $table->foreignId('reopened_by_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTimeTz('reopened_at')->nullable();
            $table->timestampsTz();

            $table->index(['bank_id', 'status', 'due_at']);
            $table->index(['assigned_to_id', 'status']);
            $table->index(['status', 'due_at']);
            $table->index('customer_id');
            $table->index('decided_by_id');
            $table->index('reopened_by_id');
        });

        // A customer has at most one open request (enforced on both engines).
        DB::statement(
            'create unique index activation_requests_one_open_unique on activation_requests (customer_id) '
            ."where status in ('submitted', 'under_review', 'awaiting_document', 'awaiting_customer')",
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('activation_requests');
    }
};
