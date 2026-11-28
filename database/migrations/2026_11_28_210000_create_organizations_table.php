<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The organization registry: one row per merchant, bank and Tayser. Its id is shared with
     * the concrete row (merchants.id = organizations.id) and is the permission team id (ADR 0005).
     */
    public function up(): void
    {
        Schema::create('organizations', function (Blueprint $table): void {
            $table->id();
            $table->string('type', 16);
            $table->timestampsTz();

            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organizations');
    }
};
