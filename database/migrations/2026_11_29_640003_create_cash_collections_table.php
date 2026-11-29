<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The cash of a delivered cash order (R7.5, MW-4.3): collected by the driver and handed to the
     * branch, or paid at the branch. A difference between the expected and the received amount is
     * recorded against the driver and settled once (driver_cash_settlements, append-only).
     */
    public function up(): void
    {
        Schema::create('cash_collections', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('order_id')->unique()->constrained('orders')->restrictOnDelete();
            $table->foreignId('merchant_id')->constrained('merchants')->restrictOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->foreignId('driver_id')->nullable()->constrained('drivers')->restrictOnDelete();
            $table->rawColumn('expected_amount', 'bigint check (expected_amount > 0)');
            $table->bigInteger('received_amount')->nullable();
            $table->bigInteger('difference_amount')->nullable();
            $table->string('status', 16);
            $table->dateTimeTz('collected_at');
            $table->dateTimeTz('received_at')->nullable();
            $table->foreignId('received_by_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestampsTz();

            $table->index(['merchant_id', 'status']);
            $table->index(['branch_id', 'status']);
            $table->index(['driver_id', 'status']);
            $table->index('received_by_id');
        });

        Schema::create('driver_cash_settlements', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('cash_collection_id')->unique()->constrained('cash_collections')->restrictOnDelete();
            $table->foreignId('driver_id')->constrained('drivers')->restrictOnDelete();
            $table->bigInteger('amount');
            $table->string('method', 32);
            $table->string('note', 500)->nullable();
            $table->foreignId('settled_by_id')->constrained('users')->restrictOnDelete();
            $table->dateTimeTz('created_at');

            $table->index('driver_id');
            $table->index('settled_by_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('driver_cash_settlements');
        Schema::dropIfExists('cash_collections');
    }
};
