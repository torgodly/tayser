<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Every finance file someone exported (MW-7.6, A-7.3): who, for which organization, what, the
     * period and the stored Excel file (private disk). A share link (MW-7.6 «رابط صالح 7 أيام»)
     * keeps only the HMAC hash of its token and when it expires.
     */
    public function up(): void
    {
        Schema::create('finance_exports', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('organization_type', 40);
            $table->unsignedBigInteger('organization_id');
            $table->foreignId('merchant_id')->nullable()->constrained('merchants')->restrictOnDelete();
            $table->foreignId('requested_by_id')->constrained('users')->restrictOnDelete();
            $table->string('type', 16);
            $table->date('period_from');
            $table->date('period_until');
            $table->string('file_path', 255);
            $table->string('file_name', 120);
            $table->string('share_token_hash', 64)->nullable()->unique();
            $table->dateTimeTz('share_expires_at')->nullable();
            $table->timestampsTz();

            $table->index(['organization_type', 'organization_id', 'created_at']);
            $table->index('merchant_id');
            $table->index('requested_by_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('finance_exports');
    }
};
