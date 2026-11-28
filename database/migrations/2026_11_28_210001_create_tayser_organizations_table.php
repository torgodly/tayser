<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tayser_organizations', function (Blueprint $table): void {
            $table->foreignId('id')->primary()->constrained('organizations')->restrictOnDelete();
            $table->ulid('public_id')->unique();
            $table->string('name', 120);
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tayser_organizations');
    }
};
