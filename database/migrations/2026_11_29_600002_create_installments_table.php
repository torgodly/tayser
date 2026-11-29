<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One monthly installment of a plan (docs/domain.md §5). A month that still fails after the
     * retry ends as `moved_to_end`, and a new installment is added after the plan's last one
     * (`moved_from_id`, R4.3); `original_due_month` keeps the month it first fell due, for arrears.
     */
    public function up(): void
    {
        Schema::create('installments', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('reference', 24)->unique();
            $table->foreignId('installment_plan_id')->constrained('installment_plans')->restrictOnDelete();
            $table->unsignedSmallInteger('sequence');
            $table->date('due_month');
            $table->date('original_due_month');
            $table->rawColumn('amount', 'bigint check (amount > 0)');
            $table->string('status', 32)->default('scheduled');
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->foreignId('moved_from_id')->nullable()->unique()->constrained('installments')->restrictOnDelete();
            $table->string('deduction_method', 16)->nullable();
            $table->string('receipt_reference', 32)->nullable();
            $table->dateTimeTz('deducted_at')->nullable();
            $table->dateTimeTz('failed_at')->nullable();
            $table->foreignId('merchant_transfer_id')->nullable()->constrained('merchant_transfers')->restrictOnDelete();
            $table->dateTimeTz('transferred_at')->nullable();
            $table->timestampsTz();

            $table->unique(['installment_plan_id', 'sequence']);
            $table->index(['status', 'due_month']);
            $table->index(['due_month', 'status']);
            $table->index('merchant_transfer_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('installments');
    }
};
