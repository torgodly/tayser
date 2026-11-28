<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Stock of a variant at a branch: available = quantity − reserved. Every reserve, release,
     * commit and adjustment is a stock movement; the unique reference per type makes the
     * Orders domain's calls idempotent.
     */
    public function up(): void
    {
        Schema::create('branch_stocks', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('product_variant_id')->constrained('product_variants')->restrictOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->rawColumn('quantity', 'integer check (quantity >= 0)')->default(0);
            $table->rawColumn('reserved', 'integer check (reserved >= 0)')->default(0);
            $table->boolean('is_available')->default(true);
            $table->timestampsTz();

            $table->unique(['product_variant_id', 'branch_id']);
            $table->index('branch_id');
        });

        Schema::create('stock_movements', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('branch_stock_id')->constrained('branch_stocks')->restrictOnDelete();
            $table->string('type', 16);
            $table->integer('quantity');
            $table->string('reference', 120);
            $table->foreignId('actor_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestampTz('created_at');

            $table->unique(['branch_stock_id', 'type', 'reference']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('branch_stocks');
    }
};
