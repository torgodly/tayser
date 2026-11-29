<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The customer's 4-digit handover code of an order (R7.4, MW-1.4). Looked up by a keyed hash
     * (unique among the store's unused codes, so staff can enter the code alone), kept encrypted
     * so the customer app can show it again, and locked for 15 minutes after 3 wrong attempts.
     */
    public function up(): void
    {
        Schema::create('pickup_codes', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('order_id')->unique()->constrained('orders')->restrictOnDelete();
            $table->foreignId('merchant_id')->constrained('merchants')->restrictOnDelete();
            $table->char('code_hash', 64);
            $table->text('code');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->dateTimeTz('locked_until')->nullable();
            $table->dateTimeTz('issued_at');
            $table->dateTimeTz('used_at')->nullable();
            $table->timestampsTz();

            $table->index(['merchant_id', 'code_hash']);
        });

        DB::statement('create unique index pickup_codes_unused_unique on pickup_codes (merchant_id, code_hash) where used_at is null');
    }

    public function down(): void
    {
        Schema::dropIfExists('pickup_codes');
    }
};
