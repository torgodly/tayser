<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * An order line with its locked prices: the rate, both merchant prices, both customer prices,
     * the plan months and the line's installment schedule (ADR 0002 §7).
     */
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('order_id')->constrained('orders')->restrictOnDelete();
            $table->foreignId('product_variant_id')->constrained('product_variants')->restrictOnDelete();
            $table->string('name', 200);
            $table->string('options', 200)->nullable();
            $table->unsignedSmallInteger('quantity');
            $table->unsignedInteger('rate_bps');
            $table->bigInteger('merchant_installment_unit_amount')->nullable();
            $table->bigInteger('merchant_cash_unit_amount')->nullable();
            $table->bigInteger('customer_installment_unit_amount')->nullable();
            $table->bigInteger('customer_cash_unit_amount')->nullable();
            $table->rawColumn('unit_amount', 'bigint check (unit_amount > 0)');
            $table->rawColumn('line_amount', 'bigint check (line_amount > 0)');
            $table->unsignedSmallInteger('plan_months')->nullable();
            $table->bigInteger('monthly_amount')->nullable();
            $table->json('schedule')->nullable();
            $table->string('status', 16);
            $table->string('rejection_reason', 32)->nullable();
            $table->timestampsTz();

            $table->index(['order_id', 'status']);
            $table->index('product_variant_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
