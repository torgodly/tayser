<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Customer questions on a product with the merchant's public answer (MW-10.2), and customer
     * reports on a product that Tayser reviews (A-6.1). Askers and reporters are the Customers
     * domain's customers, referenced by morph (ADR 0005 N5) so this slice does not depend on
     * that table.
     */
    public function up(): void
    {
        Schema::create('product_questions', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->morphs('asker');
            $table->string('asker_display_name', 60);
            $table->string('question', 500);
            $table->string('answer', 1000)->nullable();
            $table->foreignId('answered_by_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTimeTz('answered_at')->nullable();
            $table->string('status', 16)->default('unanswered');
            $table->string('hidden_reason', 500)->nullable();
            $table->foreignId('hidden_by_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTimeTz('hidden_at')->nullable();
            $table->timestampsTz();

            $table->index(['product_id', 'status', 'created_at']);
        });

        Schema::create('product_reports', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->morphs('reporter');
            $table->string('type', 24);
            $table->string('note', 500)->nullable();
            $table->string('status', 16)->default('open');
            $table->foreignId('resolved_by_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTimeTz('resolved_at')->nullable();
            $table->timestampsTz();

            $table->index(['status', 'created_at']);
            $table->index(['product_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_reports');
        Schema::dropIfExists('product_questions');
    }
};
