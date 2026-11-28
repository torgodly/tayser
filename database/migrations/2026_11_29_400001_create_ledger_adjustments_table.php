<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A proposed manual adjustment: the subject of its maker-checker request and, once approved,
     * the source of its journal entry. The lines and the decision live on the approval request.
     */
    public function up(): void
    {
        Schema::create('ledger_adjustments', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('book_type', 16);
            $table->foreignId('book_id')->constrained('organizations')->restrictOnDelete();
            $table->string('reference', 64)->nullable();
            $table->foreignId('requested_by_id')->constrained('users')->restrictOnDelete();
            $table->timestampTz('created_at');

            $table->index(['book_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ledger_adjustments');
    }
};
