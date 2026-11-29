<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * ADR 0006 QA fixes (wave 2): an account change keeps the code it was sent, so only that code
     * confirms those details; and the foreign keys looked up by code and by acceptor get indexes
     * (PostgreSQL does not index a foreign key by itself).
     */
    public function up(): void
    {
        Schema::table('account_change_requests', function (Blueprint $table): void {
            $table->foreignId('otp_challenge_id')->nullable()->after('requested_by_id')->constrained('otp_challenges')->restrictOnDelete();
            $table->index('otp_challenge_id');
        });

        Schema::table('checkouts', function (Blueprint $table): void {
            $table->index('otp_challenge_id');
        });

        Schema::table('sale_sessions', function (Blueprint $table): void {
            $table->index('otp_challenge_id');
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->index('accepted_by_id');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropIndex(['accepted_by_id']);
        });

        Schema::table('sale_sessions', function (Blueprint $table): void {
            $table->dropIndex(['otp_challenge_id']);
        });

        Schema::table('checkouts', function (Blueprint $table): void {
            $table->dropIndex(['otp_challenge_id']);
        });

        Schema::table('account_change_requests', function (Blueprint $table): void {
            $table->dropIndex(['otp_challenge_id']);
            $table->dropConstrainedForeignId('otp_challenge_id');
        });
    }
};
