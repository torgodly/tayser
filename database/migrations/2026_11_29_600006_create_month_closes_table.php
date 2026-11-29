<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A bank's closed deduction month (B-5.4, GS7-06) with the figures it was closed on. After
     * closing, a correction is a ledger adjustment.
     */
    public function up(): void
    {
        Schema::create('month_closes', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('bank_id')->constrained('banks')->restrictOnDelete();
            $table->date('month');
            $table->unsignedInteger('succeeded_count');
            $table->rawColumn('succeeded_amount', 'bigint check (succeeded_amount >= 0)');
            $table->unsignedInteger('failed_count');
            $table->rawColumn('failed_amount', 'bigint check (failed_amount >= 0)');
            $table->foreignId('closed_by_id')->constrained('users')->restrictOnDelete();
            $table->dateTimeTz('closed_at');
            $table->timestampsTz();

            $table->unique(['bank_id', 'month']);
            $table->index('closed_by_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('month_closes');
    }
};
