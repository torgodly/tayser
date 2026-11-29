<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One delivery attempt of an order by the store's driver (MW-4.1/4.2): at most two per order.
     * A failed attempt waits 24 hours for the customer's choice; the order goes back to the branch
     * after the second failure (or when the customer picks it up), with 3 days to collect it.
     */
    public function up(): void
    {
        Schema::create('deliveries', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('order_id')->constrained('orders')->restrictOnDelete();
            $table->foreignId('driver_id')->nullable()->constrained('drivers')->restrictOnDelete();
            $table->unsignedTinyInteger('attempt_no');
            $table->string('status', 24);
            $table->string('sms_status', 16)->nullable();
            $table->dateTimeTz('sms_sent_at')->nullable();
            $table->dateTimeTz('scheduled_for')->nullable();
            $table->dateTimeTz('assigned_at')->nullable();
            $table->foreignId('assigned_by_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTimeTz('dispatched_at')->nullable();
            $table->dateTimeTz('delivered_at')->nullable();
            $table->dateTimeTz('failed_at')->nullable();
            $table->string('failure_reason', 32)->nullable();
            $table->string('failure_note', 500)->nullable();
            $table->dateTimeTz('customer_choice_by')->nullable();
            $table->dateTimeTz('returned_at')->nullable();
            $table->dateTimeTz('pickup_by')->nullable();
            $table->dateTimeTz('pickup_lapsed_at')->nullable();
            $table->timestampsTz();

            $table->unique(['order_id', 'attempt_no']);
            $table->index(['driver_id', 'status']);
            $table->index(['status', 'customer_choice_by']);
            $table->index(['status', 'pickup_by']);
            $table->index(['status', 'failed_at']);
            $table->index('assigned_by_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deliveries');
    }
};
