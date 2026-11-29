<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One merchant's part of a checkout or an in-store sale (docs/domain.md §4), with the price,
     * rate and schedule snapshot taken at confirmation (ADR 0002 §7).
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('reference', 16)->nullable()->unique();
            $table->foreignId('checkout_id')->nullable()->constrained('checkouts')->restrictOnDelete();
            $table->foreignId('sale_session_id')->nullable()->unique()->constrained('sale_sessions')->restrictOnDelete();
            $table->foreignId('merchant_id')->constrained('merchants')->restrictOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->string('source', 16);
            $table->string('payment_type', 16);
            $table->string('fulfilment', 16);
            $table->string('delivery_address', 500)->nullable();
            $table->unsignedSmallInteger('plan_months')->nullable();
            $table->unsignedInteger('rate_bps');
            $table->rawColumn('total_amount', 'bigint check (total_amount >= 0)');
            $table->rawColumn('merchant_total_amount', 'bigint check (merchant_total_amount >= 0)');
            $table->bigInteger('monthly_amount')->nullable();
            $table->json('schedule')->nullable();
            $table->string('status', 32);
            $table->string('held_from', 32)->nullable();
            $table->string('hold_reason', 32)->nullable();
            $table->string('rejection_reason', 32)->nullable();
            $table->string('rejection_note', 500)->nullable();
            $table->dateTimeTz('respond_by');
            $table->dateTimeTz('deadline_paused_at')->nullable();
            $table->dateTimeTz('deadline_reminded_at')->nullable();
            $table->dateTimeTz('customer_decision_by')->nullable();
            $table->boolean('auto_accepted')->default(false);
            $table->dateTimeTz('accepted_at')->nullable();
            $table->foreignId('accepted_by_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTimeTz('ready_at')->nullable();
            $table->dateTimeTz('delivered_at')->nullable();
            $table->dateTimeTz('closed_at')->nullable();
            $table->timestampsTz();

            $table->index(['merchant_id', 'status', 'created_at']);
            $table->index(['branch_id', 'status', 'created_at']);
            $table->index(['customer_id', 'status']);
            $table->index(['status', 'respond_by']);
            $table->index(['status', 'customer_decision_by']);
            $table->index('checkout_id');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
