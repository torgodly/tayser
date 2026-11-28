<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A sellable option of a product (colour, capacity). Null price overrides fall back to the
     * product's prices. Every product has at least one variant.
     */
    public function up(): void
    {
        Schema::create('product_variants', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->json('options');
            $table->string('sku', 64)->nullable();
            $table->rawColumn('merchant_installment_amount', 'bigint check (merchant_installment_amount > 0)')->nullable();
            $table->rawColumn('merchant_cash_amount', 'bigint check (merchant_cash_amount > 0)')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestampsTz();

            $table->unique(['product_id', 'sku']);
            $table->index(['product_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_variants');
    }
};
