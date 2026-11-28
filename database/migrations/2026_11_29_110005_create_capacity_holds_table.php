<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Monthly capacity held for a customer by another domain's record (an accepted order) until it
     * is released (docs/domain.md §8.3). One hold per holder.
     */
    public function up(): void
    {
        Schema::create('capacity_holds', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->string('holder_type', 32);
            $table->unsignedBigInteger('holder_id');
            $table->rawColumn('monthly_amount', 'bigint check (monthly_amount > 0)');
            $table->string('status', 16)->default('held');
            $table->dateTimeTz('released_at')->nullable();
            $table->timestampsTz();

            $table->unique(['holder_type', 'holder_id']);
            $table->index(['customer_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('capacity_holds');
    }
};
