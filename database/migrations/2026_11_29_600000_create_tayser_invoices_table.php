<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tayser's monthly share invoice to a merchant (INV-TS-YYYY-MM-####, rules.md §5): one per
     * merchant and Tripoli month, its two lines (collected installments, cash sales) each rounded
     * once, and the amount paid against it. The accruals it bills are listed in
     * `tayser_invoice_accruals` (one invoice per accrual).
     */
    public function up(): void
    {
        Schema::create('tayser_invoices', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('reference', 24)->unique();
            $table->foreignId('merchant_id')->constrained('merchants')->restrictOnDelete();
            $table->date('period_start');
            $table->unsignedInteger('sequence');
            $table->rawColumn('rate_bps', 'integer check (rate_bps between 0 and 10000)')->nullable();
            $table->rawColumn('installment_base_amount', 'bigint check (installment_base_amount >= 0)')->default(0);
            $table->rawColumn('installment_share_amount', 'bigint check (installment_share_amount >= 0)')->default(0);
            $table->rawColumn('cash_base_amount', 'bigint check (cash_base_amount >= 0)')->default(0);
            $table->rawColumn('cash_share_amount', 'bigint check (cash_share_amount >= 0)')->default(0);
            $table->rawColumn('accrued_amount', 'bigint check (accrued_amount >= 0)')->default(0);
            $table->rawColumn('total_amount', 'bigint check (total_amount >= 0)')->default(0);
            $table->rawColumn('paid_amount', 'bigint check (paid_amount >= 0 and paid_amount <= total_amount)')->default(0);
            $table->string('status', 16)->default('upcoming');
            $table->date('issued_on');
            $table->date('due_on');
            $table->dateTimeTz('issued_at')->nullable();
            $table->date('auto_debit_on')->nullable();
            $table->dateTimeTz('auto_debit_attempted_at')->nullable();
            $table->unsignedSmallInteger('reminder_count')->default(0);
            $table->dateTimeTz('last_reminded_at')->nullable();
            $table->dateTimeTz('suspension_suggested_at')->nullable();
            $table->dateTimeTz('paid_at')->nullable();
            $table->timestampsTz();

            $table->unique(['merchant_id', 'period_start']);
            $table->unique(['period_start', 'sequence']);
            $table->index(['status', 'due_on']);
            $table->index(['status', 'auto_debit_on']);
            $table->index(['merchant_id', 'status']);
        });

        Schema::create('tayser_invoice_accruals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tayser_invoice_id')->constrained('tayser_invoices')->restrictOnDelete();
            $table->foreignId('share_accrual_id')->unique()->constrained('share_accruals')->restrictOnDelete();
            $table->timestampTz('created_at')->nullable();

            $table->index('tayser_invoice_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tayser_invoice_accruals');
        Schema::dropIfExists('tayser_invoices');
    }
};
