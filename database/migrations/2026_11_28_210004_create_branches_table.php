<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('merchant_id')->constrained('merchants')->restrictOnDelete();
            $table->string('name', 120);
            $table->string('address', 255)->nullable();
            $table->string('acceptance_mode', 16)->default('manual');
            $table->rawColumn('response_hours', 'integer check (response_hours between 1 and 72)')->default(24);
            $table->string('status', 16)->default('setting_up');
            $table->timestampsTz();

            $table->index(['merchant_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('branches');
    }
};
