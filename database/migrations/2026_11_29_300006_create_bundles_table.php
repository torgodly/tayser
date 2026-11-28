<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A merchant's bundle of 2–5 products with its own merchant prices (MW-2.4). At most three
     * are active per merchant; one is auto-stopped while a contained product is sold out.
     */
    public function up(): void
    {
        Schema::create('bundles', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('merchant_id')->constrained('merchants')->restrictOnDelete();
            $table->string('name', 120);
            $table->rawColumn('merchant_installment_amount', 'bigint check (merchant_installment_amount > 0)');
            $table->rawColumn('merchant_cash_amount', 'bigint check (merchant_cash_amount > 0)')->nullable();
            $table->json('plan_months');
            $table->string('status', 16)->default('stopped');
            $table->dateTimeTz('auto_stopped_at')->nullable();
            $table->foreignId('last_edited_by_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestampsTz();

            $table->index(['merchant_id', 'status']);
        });

        Schema::create('bundle_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('bundle_id')->constrained('bundles')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();

            $table->unique(['bundle_id', 'product_id']);
            $table->index('product_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bundle_items');
        Schema::dropIfExists('bundles');
    }
};
