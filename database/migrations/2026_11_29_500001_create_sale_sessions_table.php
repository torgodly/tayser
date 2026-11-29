<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * An in-store sale (MW-1.2, GS4-01..03): a seller's cart at a branch, linked to a customer by
     * phone or a 10-minute link code, confirmed by the customer within 30 minutes.
     */
    public function up(): void
    {
        Schema::create('sale_sessions', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('merchant_id')->constrained('merchants')->restrictOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->foreignId('seller_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->restrictOnDelete();
            $table->string('customer_phone', 20)->nullable();
            $table->json('cart');
            $table->unsignedSmallInteger('plan_months')->nullable();
            $table->string('link_code_hash', 64)->nullable()->unique();
            $table->dateTimeTz('link_code_expires_at')->nullable();
            $table->dateTimeTz('confirm_by')->nullable();
            $table->string('outcome', 32)->nullable();
            $table->foreignId('otp_challenge_id')->nullable()->constrained('otp_challenges')->restrictOnDelete();
            $table->string('status', 32);
            $table->dateTimeTz('closed_at')->nullable();
            $table->timestampsTz();

            $table->index(['branch_id', 'created_at']);
            $table->index(['merchant_id', 'created_at']);
            $table->index(['status', 'confirm_by']);
            $table->index(['customer_id', 'status']);
            $table->index('seller_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sale_sessions');
    }
};
