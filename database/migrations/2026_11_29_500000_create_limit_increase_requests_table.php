<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Limit-increase requests (MW8, B-4): a merchant asks for a higher monthly limit for one
     * customer, the customer consents, then the customer's bank decides. Amounts are monthly
     * dirham; ratios are basis points of the bank's salary.
     */
    public function up(): void
    {
        Schema::create('limit_increase_requests', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('reference', 16)->unique();
            $table->foreignId('merchant_id')->constrained('merchants')->restrictOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->restrictOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('bank_id')->constrained('banks')->restrictOnDelete();
            $table->foreignId('requested_by_id')->constrained('users')->restrictOnDelete();
            $table->nullableMorphs('source');
            $table->rawColumn('requested_amount', 'bigint check (requested_amount > 0)');
            $table->rawColumn('shortfall_amount', 'bigint check (shortfall_amount > 0)')->nullable();
            $table->string('reason', 32);
            $table->string('reason_note', 200)->nullable();
            $table->string('status', 32)->default('awaiting_customer');
            $table->dateTimeTz('customer_deadline_at');
            $table->dateTimeTz('last_reminded_at')->nullable();
            $table->unsignedSmallInteger('reminder_count')->default(0);
            $table->dateTimeTz('customer_responded_at')->nullable();
            $table->dateTimeTz('bank_deadline_at')->nullable();
            $table->foreignId('recommended_by_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->rawColumn('recommended_amount', 'bigint check (recommended_amount > 0)')->nullable();
            $table->string('recommendation_note', 500)->nullable();
            $table->dateTimeTz('recommended_at')->nullable();
            $table->rawColumn('approved_amount', 'bigint check (approved_amount > 0)')->nullable();
            $table->unsignedSmallInteger('previous_ratio_bps')->nullable();
            $table->unsignedSmallInteger('approved_ratio_bps')->nullable();
            $table->foreignId('decided_by_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTimeTz('decided_at')->nullable();
            $table->string('rejection_reason', 32)->nullable();
            $table->string('rejection_note', 500)->nullable();
            $table->string('expired_stage', 16)->nullable();
            $table->dateTimeTz('closed_at')->nullable();
            $table->dateTimeTz('next_allowed_at')->nullable();
            $table->timestampsTz();

            $table->index(['merchant_id', 'status', 'created_at']);
            $table->index(['merchant_id', 'customer_id', 'next_allowed_at']);
            $table->index(['bank_id', 'status', 'bank_deadline_at']);
            $table->index(['status', 'customer_deadline_at']);
            $table->index(['status', 'bank_deadline_at']);
            $table->index('customer_id');
            $table->index('branch_id');
            $table->index('requested_by_id');
            $table->index('recommended_by_id');
            $table->index('decided_by_id');
        });

        // One open request per merchant and customer (MW-8.3), enforced on both engines.
        DB::statement(
            'create unique index limit_increase_requests_one_open_unique on limit_increase_requests (merchant_id, customer_id) '
            ."where status in ('awaiting_customer', 'at_bank', 'awaiting_bank_manager')",
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('limit_increase_requests');
    }
};
