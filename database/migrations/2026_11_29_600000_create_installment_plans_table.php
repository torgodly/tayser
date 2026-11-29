<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * An installment plan, created when an installment order is delivered (docs/domain.md §5): the
     * order's snapshot schedule, rate and months, the bank that deducts it and the first deduction
     * month after delivery. `first_sent_to_bank_at` marks when the bank first received the plan's
     * deduction, after which the bank's own file counts it among the customer's deductions.
     */
    public function up(): void
    {
        Schema::create('installment_plans', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('order_id')->unique()->constrained('orders')->restrictOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('merchant_id')->constrained('merchants')->restrictOnDelete();
            $table->foreignId('bank_id')->constrained('banks')->restrictOnDelete();
            $table->unsignedSmallInteger('months');
            $table->rawColumn('monthly_amount', 'bigint check (monthly_amount > 0)');
            $table->rawColumn('total_amount', 'bigint check (total_amount > 0)');
            $table->unsignedInteger('rate_bps');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('status', 16)->default('active');
            $table->dateTimeTz('first_sent_to_bank_at')->nullable();
            $table->dateTimeTz('completed_at')->nullable();
            $table->dateTimeTz('cancelled_at')->nullable();
            $table->timestampsTz();

            $table->index(['customer_id', 'status']);
            $table->index(['merchant_id', 'status']);
            $table->index(['bank_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('installment_plans');
    }
};
