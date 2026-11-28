<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Immutable double-entry journal (ADR 0002 §8). The unique key makes every posting idempotent
     * per book, event, source and key; a correction is a reversing entry that names the original.
     */
    public function up(): void
    {
        Schema::create('journal_entries', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('book_type', 16);
            $table->foreignId('book_id')->constrained('organizations')->restrictOnDelete();
            $table->string('event_type', 40);
            $table->string('source_type', 40);
            $table->unsignedBigInteger('source_id');
            $table->string('idempotency_key', 120);
            $table->foreignId('reversal_of_id')->nullable()->unique()->constrained('journal_entries')->restrictOnDelete();
            $table->string('memo', 500);
            $table->dateTimeTz('posted_at');
            $table->foreignId('posted_by_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestampTz('created_at');

            $table->unique(['book_id', 'event_type', 'source_type', 'source_id', 'idempotency_key'], 'journal_entries_posting_unique');
            $table->index(['book_id', 'posted_at']);
            $table->index(['source_type', 'source_id']);
        });

        Schema::create('journal_lines', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('journal_entry_id')->constrained('journal_entries')->restrictOnDelete();
            $table->foreignId('ledger_account_id')->constrained('ledger_accounts')->restrictOnDelete();
            $table->rawColumn('debit_amount', 'bigint check (debit_amount >= 0)');
            $table->rawColumn('credit_amount', 'bigint check (credit_amount >= 0)');
            $table->nullableMorphs('counterparty');
            $table->string('description', 255)->nullable();

            $table->index(['ledger_account_id', 'journal_entry_id']);
            $table->index('journal_entry_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_lines');
        Schema::dropIfExists('journal_entries');
    }
};
