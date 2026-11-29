<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The owner's consent (by code) that the bank holding the store's transfer account debits
     * Tayser's invoice from the monthly installment transfer (MW-7.2, GS8-05). At most one active
     * mandate per store; a stopped one is kept as history.
     */
    public function up(): void
    {
        Schema::create('auto_debit_mandates', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('merchant_id')->constrained('merchants')->restrictOnDelete();
            $table->foreignId('bank_id')->constrained('banks')->restrictOnDelete();
            $table->string('status', 16)->default('active');
            $table->foreignId('enabled_by_id')->constrained('users')->restrictOnDelete();
            $table->dateTimeTz('enabled_at');
            $table->foreignId('stopped_by_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTimeTz('stopped_at')->nullable();
            $table->timestampsTz();

            $table->index(['merchant_id', 'status']);
            $table->index('bank_id');
            $table->index('enabled_by_id');
            $table->index('stopped_by_id');
        });

        DB::statement("create unique index auto_debit_mandates_one_active_unique on auto_debit_mandates (merchant_id) where status = 'active'");
    }

    public function down(): void
    {
        Schema::dropIfExists('auto_debit_mandates');
    }
};
