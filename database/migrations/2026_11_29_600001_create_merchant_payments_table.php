<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A merchant's payment of Tayser's share, made outside the bank system (rules.md R5.5):
     * recorded by Tayser finance, reported by the owner («دفعت») for finance to verify, or debited
     * from the monthly transfer (auto-debit). A verified payment is applied (posted to the ledger and
     * allocated to invoices oldest first) at once when it names an invoice, or when finance matches
     * it (GS8-05). `allocated_amount` is the part already settling invoices; the rest is credit.
     */
    public function up(): void
    {
        Schema::create('merchant_payments', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('merchant_id')->constrained('merchants')->restrictOnDelete();
            $table->foreignId('tayser_invoice_id')->nullable()->constrained('tayser_invoices')->restrictOnDelete();
            $table->rawColumn('amount', 'bigint check (amount > 0)');
            $table->rawColumn('allocated_amount', 'bigint check (allocated_amount >= 0 and allocated_amount <= amount)')->default(0);
            $table->string('method', 16);
            $table->string('reference', 64)->nullable();
            $table->date('paid_on');
            $table->string('status', 24)->default('pending_verification');
            $table->foreignId('submitted_by_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('recorded_by_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTimeTz('verify_by')->nullable();
            $table->dateTimeTz('verified_at')->nullable();
            $table->dateTimeTz('not_found_at')->nullable();
            $table->string('not_found_note', 500)->nullable();
            $table->dateTimeTz('applied_at')->nullable();
            $table->foreignId('applied_by_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->timestampsTz();

            $table->index(['merchant_id', 'status']);
            $table->index(['status', 'verify_by']);
            $table->index(['merchant_id', 'applied_at']);
            $table->index('tayser_invoice_id');
            $table->index('submitted_by_id');
            $table->index('recorded_by_id');
            $table->index('applied_by_id');
        });

        Schema::create('merchant_payment_allocations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('merchant_payment_id')->constrained('merchant_payments')->restrictOnDelete();
            $table->foreignId('tayser_invoice_id')->constrained('tayser_invoices')->restrictOnDelete();
            $table->rawColumn('amount', 'bigint check (amount > 0)');
            $table->timestampTz('created_at')->nullable();

            $table->index('merchant_payment_id');
            $table->index('tayser_invoice_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('merchant_payment_allocations');
        Schema::dropIfExists('merchant_payments');
    }
};
