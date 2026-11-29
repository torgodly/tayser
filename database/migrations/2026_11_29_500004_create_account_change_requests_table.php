<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A request to start paying a merchant into a new account (ACC-nnnn, GS9, B-6.2): owner code,
     * then Tayser's ownership check, then the bank's beneficiary confirmation. The onboarding
     * account goes through the same request (GS1-03), with no previous account.
     */
    public function up(): void
    {
        Schema::create('account_change_requests', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('merchant_id')->constrained('merchants')->restrictOnDelete();
            $table->foreignId('transfer_account_id')->unique()->constrained('transfer_accounts')->restrictOnDelete();
            $table->foreignId('previous_account_id')->nullable()->constrained('transfer_accounts')->restrictOnDelete();
            $table->foreignId('bank_id')->constrained('banks')->restrictOnDelete();
            $table->foreignId('requested_by_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('status', 24)->default('pending_otp');
            $table->dateTimeTz('owner_confirmed_at')->nullable();
            $table->string('rejection_reason', 32)->nullable();
            $table->string('rejection_note', 500)->nullable();
            $table->foreignId('rejected_by_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTimeTz('decided_at')->nullable();
            $table->timestampsTz();

            $table->index(['merchant_id', 'status']);
            $table->index(['bank_id', 'status']);
            $table->index(['status', 'created_at']);
            $table->index('previous_account_id');
            $table->index('requested_by_id');
            $table->index('rejected_by_id');
        });

        DB::statement("create unique index account_change_requests_one_open_unique on account_change_requests (merchant_id) where status in ('pending_otp', 'tayser_review', 'bank_confirming')");
    }

    public function down(): void
    {
        Schema::dropIfExists('account_change_requests');
    }
};
