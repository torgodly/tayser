<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One installment in one deduction batch (docs/domain.md §5): attempt 1 on the deduction day,
     * 2 on the retry day. The result stays empty until the bank reports it; a partial deduction is
     * recorded as failed (R4.2).
     */
    public function up(): void
    {
        Schema::create('deduction_attempts', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('installment_id')->constrained('installments')->restrictOnDelete();
            $table->foreignId('deduction_batch_id')->constrained('deduction_batches')->restrictOnDelete();
            $table->unsignedTinyInteger('attempt_no');
            $table->rawColumn('amount', 'bigint check (amount > 0)');
            $table->string('result', 24)->nullable();
            $table->string('reason', 32)->nullable();
            $table->bigInteger('reported_amount')->nullable();
            $table->date('reported_on')->nullable();
            $table->string('source', 16)->nullable();
            $table->foreignId('recorded_by_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTimeTz('resulted_at')->nullable();
            $table->timestampsTz();

            $table->unique(['installment_id', 'attempt_no']);
            $table->index(['deduction_batch_id', 'result']);
            $table->index('recorded_by_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deduction_attempts');
    }
};
