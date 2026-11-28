<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tayser's product categories (A-6.2). `installments_allowed` false is a cash-only category;
     * `cash_allowed` false is an installment-only one. At least one of them holds.
     */
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('name_ar', 80)->unique();
            $table->string('name_en', 80)->unique();
            $table->boolean('installments_allowed')->default(true);
            $table->boolean('cash_allowed')->default(true);
            $table->boolean('is_active')->default(true);
            $table->foreignId('last_changed_by_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestampsTz();

            $table->index(['is_active', 'installments_allowed']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
