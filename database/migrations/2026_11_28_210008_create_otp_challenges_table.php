<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('otp_challenges', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('phone', 20);
            $table->string('purpose', 32);
            $table->string('code_hash');
            $table->rawColumn('attempts', 'integer check (attempts >= 0)')->default(0);
            $table->dateTimeTz('expires_at');
            $table->dateTimeTz('resend_available_at');
            $table->dateTimeTz('consumed_at')->nullable();
            $table->dateTimeTz('invalidated_at')->nullable();
            $table->timestampsTz();

            $table->index(['phone', 'purpose', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('otp_challenges');
    }
};
