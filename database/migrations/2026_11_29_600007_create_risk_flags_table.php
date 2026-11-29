<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A customer flag (docs/domain.md §2; minimal until the Risk domain lands): raised after three
     * failed installments, which also blocks new installment purchases (R4.6, GS7-04), and lifted
     * only through a second approval. One active flag per customer and type.
     */
    public function up(): void
    {
        Schema::create('risk_flags', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->string('type', 24);
            $table->string('status', 16)->default('active');
            $table->unsignedSmallInteger('failure_count')->default(0);
            $table->dateTimeTz('raised_at');
            $table->foreignId('lifted_by_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTimeTz('lifted_at')->nullable();
            $table->timestampsTz();

            $table->index(['customer_id', 'type', 'status']);
            $table->index(['status', 'raised_at']);
            $table->index('lifted_by_id');
        });

        DB::statement("create unique index risk_flags_one_active_unique on risk_flags (customer_id, type) where status = 'active'");
    }

    public function down(): void
    {
        Schema::dropIfExists('risk_flags');
    }
};
