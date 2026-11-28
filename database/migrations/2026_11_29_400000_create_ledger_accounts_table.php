<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One row per account of a book; a book is an organization (merchant, bank or Tayser).
     */
    public function up(): void
    {
        Schema::create('ledger_accounts', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('book_type', 16);
            $table->foreignId('book_id')->constrained('organizations')->restrictOnDelete();
            $table->string('code', 8);
            $table->string('name_ar', 120);
            $table->string('name_en', 120);
            $table->string('type', 16);
            $table->timestampsTz();

            $table->unique(['book_id', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ledger_accounts');
    }
};
