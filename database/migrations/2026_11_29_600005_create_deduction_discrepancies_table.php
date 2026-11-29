<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A row of a bank's results file that does not match cleanly (B-5.2): a partial deduction, an
     * unknown account, a duplicate or a higher amount. Each needs the officer's decision before the
     * batch is approved. The reported account number is personal data and stored encrypted.
     */
    public function up(): void
    {
        Schema::create('deduction_discrepancies', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('deduction_batch_id')->constrained('deduction_batches')->restrictOnDelete();
            $table->foreignId('deduction_attempt_id')->nullable()->constrained('deduction_attempts')->restrictOnDelete();
            $table->unsignedInteger('row_number');
            $table->string('kind', 24);
            $table->string('reported_reference', 64)->nullable();
            $table->text('reported_account')->nullable();
            $table->bigInteger('reported_amount')->nullable();
            $table->bigInteger('expected_amount')->nullable();
            $table->date('reported_on')->nullable();
            $table->string('decision', 24)->nullable();
            $table->foreignId('decided_by_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTimeTz('decided_at')->nullable();
            $table->timestampsTz();

            $table->index(['deduction_batch_id', 'decision']);
            $table->index('deduction_attempt_id');
            $table->index('decided_by_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deduction_discrepancies');
    }
};
