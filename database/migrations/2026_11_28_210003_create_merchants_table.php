<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Minimal merchant record for Phase 0; Phase 1 adds the commercial-register, catalogue and
     * fulfilment fields from docs/domain.md §1.
     */
    public function up(): void
    {
        Schema::create('merchants', function (Blueprint $table): void {
            $table->foreignId('id')->primary()->constrained('organizations')->restrictOnDelete();
            $table->ulid('public_id')->unique();
            $table->string('legal_name', 160);
            $table->string('trade_name', 120);
            $table->rawColumn('rate_bps', 'integer check (rate_bps between 0 and 10000)');
            $table->boolean('is_cash_enabled')->default(false);
            $table->string('status', 32)->default('pending_activation');
            $table->string('suspension_reason', 500)->nullable();
            $table->dateTimeTz('installment_selling_suspended_at')->nullable();
            $table->timestampsTz();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('merchants');
    }
};
