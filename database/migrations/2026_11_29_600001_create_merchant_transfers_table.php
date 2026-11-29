<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The bank's monthly transfer to one merchant of the installments it actually deducted
     * (Changelog 3.2, B-6.1, MW-6.3): one row per bank, merchant and deduction month.
     */
    public function up(): void
    {
        Schema::create('merchant_transfers', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('bank_id')->constrained('banks')->restrictOnDelete();
            $table->foreignId('merchant_id')->constrained('merchants')->restrictOnDelete();
            $table->date('month');
            $table->date('scheduled_on');
            $table->rawColumn('amount', 'bigint check (amount >= 0)')->default(0);
            $table->unsignedInteger('installment_count')->default(0);
            $table->string('status', 16)->default('scheduled');
            $table->string('paused_reason', 32)->nullable();
            $table->string('failure_reason', 200)->nullable();
            $table->foreignId('transfer_account_id')->nullable()->constrained('transfer_accounts')->restrictOnDelete();
            $table->string('bank_reference', 64)->nullable();
            $table->foreignId('executed_by_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTimeTz('sent_at')->nullable();
            $table->foreignId('confirmed_by_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTimeTz('received_at')->nullable();
            $table->timestampsTz();

            $table->unique(['bank_id', 'merchant_id', 'month']);
            $table->index(['merchant_id', 'month']);
            $table->index(['bank_id', 'status', 'scheduled_on']);
            $table->index('transfer_account_id');
            $table->index('executed_by_id');
            $table->index('confirmed_by_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('merchant_transfers');
    }
};
