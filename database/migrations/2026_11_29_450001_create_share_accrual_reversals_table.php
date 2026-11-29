<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Marks a share accrual reversed (a returned transfer, a cancelled delivery) without updating
     * the append-only accrual: one row per reversed accrual. Statements and charges skip it.
     */
    public function up(): void
    {
        Schema::create('share_accrual_reversals', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('share_accrual_id')->unique()->constrained('share_accruals')->restrictOnDelete();
            $table->string('reason', 500);
            $table->foreignId('reversed_by_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTimeTz('reversed_at');
            $table->timestampTz('created_at');

            $table->index('reversed_by_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('share_accrual_reversals');
    }
};
