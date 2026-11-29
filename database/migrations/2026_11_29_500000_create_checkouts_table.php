<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A customer's cart across merchants, waiting for the confirmation code (GS3-01) or for the
     * bank's activation (GS3-06). Placing it creates one order per merchant.
     */
    public function up(): void
    {
        Schema::create('checkouts', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->string('payment_type', 16);
            $table->string('fulfilment', 16);
            $table->string('delivery_address', 500)->nullable();
            $table->json('cart');
            $table->string('status', 32);
            $table->foreignId('otp_challenge_id')->nullable()->constrained('otp_challenges')->restrictOnDelete();
            $table->dateTimeTz('placed_at')->nullable();
            $table->dateTimeTz('cancelled_at')->nullable();
            $table->string('cancel_reason', 64)->nullable();
            $table->timestampsTz();

            $table->index(['customer_id', 'status']);
            $table->index(['status', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('checkouts');
    }
};
