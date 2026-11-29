<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * When the bank was first asked to pay the transfer (wave 3 M2): the payment is claimed before
     * the gateway is called, and a retry replays the same idempotency key.
     */
    public function up(): void
    {
        Schema::table('merchant_transfers', function (Blueprint $table): void {
            $table->dateTimeTz('payment_attempted_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('merchant_transfers', function (Blueprint $table): void {
            $table->dropColumn('payment_attempted_at');
        });
    }
};
