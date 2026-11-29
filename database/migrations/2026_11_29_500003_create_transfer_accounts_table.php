<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The bank account a merchant's monthly transfers go to (GS1-03, MW-11.4). The IBAN is
     * encrypted; its last four digits are kept for the masked display and a keyed hash for
     * comparisons. It is usable only once Tayser verified ownership and the bank confirmed the
     * beneficiary; at most one account per merchant is active.
     */
    public function up(): void
    {
        Schema::create('transfer_accounts', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('merchant_id')->constrained('merchants')->restrictOnDelete();
            $table->foreignId('bank_id')->constrained('banks')->restrictOnDelete();
            $table->text('iban');
            $table->char('iban_hash', 64);
            $table->char('iban_last4', 4);
            $table->string('holder_name', 160);
            $table->boolean('is_active')->default(false);
            $table->dateTimeTz('tayser_verified_at')->nullable();
            $table->foreignId('tayser_verified_by_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTimeTz('bank_confirmed_at')->nullable();
            $table->foreignId('bank_confirmed_by_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTimeTz('deactivated_at')->nullable();
            $table->timestampsTz();

            $table->index(['merchant_id', 'is_active']);
            $table->index('bank_id');
            $table->index('iban_hash');
            $table->index('tayser_verified_by_id');
            $table->index('bank_confirmed_by_id');
        });

        DB::statement('create unique index transfer_accounts_one_active_unique on transfer_accounts (merchant_id) where is_active');
    }

    public function down(): void
    {
        Schema::dropIfExists('transfer_accounts');
    }
};
