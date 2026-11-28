<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trusted_devices', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->char('fingerprint_hash', 64);
            $table->string('name', 120);
            $table->string('ip_address', 45)->nullable();
            $table->dateTimeTz('first_seen_at');
            $table->dateTimeTz('last_seen_at');
            $table->dateTimeTz('expires_at');
            $table->unsignedSmallInteger('failed_sign_in_attempts')->default(0);
            $table->timestampsTz();

            $table->unique(['user_id', 'fingerprint_hash']);
            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trusted_devices');
    }
};
