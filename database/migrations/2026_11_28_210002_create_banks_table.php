<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('banks', function (Blueprint $table): void {
            $table->foreignId('id')->primary()->constrained('organizations')->restrictOnDelete();
            $table->ulid('public_id')->unique();
            $table->string('name', 120);
            $table->string('code', 16)->unique();
            $table->string('integration_mode', 16)->default('manual');
            $table->rawColumn('deduction_day', 'integer check (deduction_day between 1 and 28)')->default(25);
            $table->rawColumn('retry_day', 'integer check (retry_day between 1 and 28)')->default(28);
            $table->rawColumn('transfer_day', 'integer check (transfer_day between 1 and 28)')->default(1);
            $table->string('limit_policy', 16)->default('fixed_ratio');
            $table->rawColumn('base_ratio_bps', 'integer check (base_ratio_bps between 0 and 10000)')->default(3300);
            $table->rawColumn('officer_limit_ratio_bps', 'integer check (officer_limit_ratio_bps between 0 and 10000)')->default(5000);
            $table->string('status', 16)->default('active');
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('banks');
    }
};
