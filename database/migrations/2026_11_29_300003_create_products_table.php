<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A merchant's product with its two merchant prices (rules R2.2), optional compare-at, cost
     * and delivery fee, the plan lengths it allows, its lifecycle and Tayser's moderation.
     */
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('merchant_id')->constrained('merchants')->restrictOnDelete();
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->string('name', 160);
            $table->string('sku', 64)->nullable();
            $table->text('description')->nullable();
            $table->json('specs')->nullable();
            $table->rawColumn('merchant_installment_amount', 'bigint check (merchant_installment_amount > 0)')->nullable();
            $table->rawColumn('merchant_cash_amount', 'bigint check (merchant_cash_amount > 0)')->nullable();
            $table->rawColumn('compare_at_amount', 'bigint check (compare_at_amount > 0)')->nullable();
            $table->rawColumn('cost_amount', 'bigint check (cost_amount >= 0)')->nullable();
            $table->rawColumn('delivery_fee_amount', 'bigint check (delivery_fee_amount >= 0)')->nullable();
            $table->json('allowed_plan_months');
            $table->string('status', 16)->default('draft');
            $table->dateTimeTz('published_at')->nullable();
            $table->dateTimeTz('archived_at')->nullable();
            $table->dateTimeTz('hidden_by_tayser_at')->nullable();
            $table->string('hidden_reason', 500)->nullable();
            $table->foreignId('hidden_by_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('last_edited_by_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTimeTz('last_edited_at')->nullable();
            $table->timestampsTz();

            $table->unique(['merchant_id', 'name']);
            $table->unique(['merchant_id', 'sku']);
            $table->index(['merchant_id', 'status']);
            $table->index(['category_id', 'status', 'hidden_by_tayser_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
