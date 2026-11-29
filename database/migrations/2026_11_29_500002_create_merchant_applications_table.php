<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A store's onboarding application (MW-0.4, A-3.1). Step data is kept as JSON per step; the
     * owner's passport and the account number are encrypted. Documents live in medialibrary.
     */
    public function up(): void
    {
        Schema::create('merchant_applications', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('owner_phone', 20);
            $table->string('owner_name', 120)->nullable();
            $table->string('locale', 5)->default('ar');
            $table->string('status', 16)->default('draft');
            $table->unsignedTinyInteger('step')->default(1);
            $table->string('cr_number', 32)->nullable();
            $table->json('commercial_register')->nullable();
            $table->json('business')->nullable();
            $table->text('passport')->nullable();
            $table->json('branches')->nullable();
            $table->foreignId('transfer_bank_id')->nullable()->constrained('banks')->restrictOnDelete();
            $table->text('transfer_iban')->nullable();
            $table->string('transfer_holder_name', 160)->nullable();
            $table->json('sales_settings')->nullable();
            $table->json('consents')->nullable();
            $table->json('missing_items')->nullable();
            $table->string('rejection_reason', 32)->nullable();
            $table->string('rejection_note', 500)->nullable();
            $table->rawColumn('rate_bps', 'integer check (rate_bps between 1 and 10000)')->nullable();
            $table->foreignId('reviewed_by_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('merchant_id')->nullable()->unique()->constrained('merchants')->restrictOnDelete();
            $table->dateTimeTz('expires_at')->nullable();
            $table->dateTimeTz('submitted_at')->nullable();
            $table->dateTimeTz('review_due_at')->nullable();
            $table->dateTimeTz('reviewed_at')->nullable();
            $table->dateTimeTz('activated_at')->nullable();
            $table->timestampsTz();

            $table->index(['owner_phone', 'status']);
            $table->index(['status', 'review_due_at']);
            $table->index(['status', 'expires_at']);
            $table->index('cr_number');
            $table->index('transfer_bank_id');
            $table->index('reviewed_by_id');
        });

        // One application in progress per phone; an activated one is history.
        DB::statement("create unique index merchant_applications_one_open_unique on merchant_applications (owner_phone) where status <> 'activated'");
    }

    public function down(): void
    {
        Schema::dropIfExists('merchant_applications');
    }
};
