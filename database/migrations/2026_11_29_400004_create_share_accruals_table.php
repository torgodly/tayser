<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tayser's share earned on one transferred installment or one delivered cash sale (ADR 0002
     * §6). One accrual per source; `accrued_on` is the Tripoli business date the statement uses.
     */
    public function up(): void
    {
        Schema::create('share_accruals', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('merchant_id')->constrained('merchants')->restrictOnDelete();
            $table->string('source_type', 40);
            $table->unsignedBigInteger('source_id');
            $table->string('sale_type', 16);
            $table->rawColumn('base_amount', 'bigint check (base_amount > 0)');
            $table->rawColumn('rate_bps', 'integer check (rate_bps between 0 and 10000)');
            $table->rawColumn('share_amount', 'bigint check (share_amount >= 0)');
            $table->dateTimeTz('accrued_at');
            $table->date('accrued_on');
            $table->timestampTz('created_at');

            $table->unique(['source_type', 'source_id']);
            $table->index(['merchant_id', 'accrued_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('share_accruals');
    }
};
