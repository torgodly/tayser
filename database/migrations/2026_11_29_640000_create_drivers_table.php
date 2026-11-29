<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The store's driver registry (MW-4.4): organisation only, no login and no app. The phone
     * (E.164) receives the order details by SMS and is unique within the store.
     */
    public function up(): void
    {
        Schema::create('drivers', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('merchant_id')->constrained('merchants')->restrictOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->string('name', 120);
            $table->string('phone', 16);
            $table->string('vehicle', 80)->nullable();
            $table->string('status', 16);
            $table->dateTimeTz('suspended_at')->nullable();
            $table->timestampsTz();

            $table->unique(['merchant_id', 'phone']);
            $table->index(['merchant_id', 'status']);
            $table->index(['branch_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drivers');
    }
};
