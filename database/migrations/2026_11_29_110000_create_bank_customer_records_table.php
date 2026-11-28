<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The bank's own customer file (KYC and salary), synced by API banks and imported by manual
     * banks; activation requests are matched against it field by field.
     */
    public function up(): void
    {
        Schema::create('bank_customer_records', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('bank_id')->constrained('banks')->restrictOnDelete();
            $table->char('national_id_hash', 64);
            $table->string('name', 120);
            $table->text('account_number');
            $table->string('account_type', 16);
            $table->boolean('salary_in_own_name')->default(true);
            $table->string('employer', 160)->nullable();
            $table->rawColumn('salary_amount', 'bigint check (salary_amount >= 0)');
            $table->rawColumn('existing_deductions_amount', 'bigint check (existing_deductions_amount >= 0)')->default(0);
            $table->string('phone', 20)->nullable();
            $table->dateTimeTz('synced_at');
            $table->timestampsTz();

            $table->unique(['bank_id', 'national_id_hash']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_customer_records');
    }
};
