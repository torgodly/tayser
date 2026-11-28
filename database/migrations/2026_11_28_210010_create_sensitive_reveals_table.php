<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sensitive_reveals', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->morphs('subject');
            $table->string('field', 32);
            $table->string('reason', 500);
            $table->dateTimeTz('expires_at');
            $table->timestampsTz();

            $table->index(['user_id', 'subject_type', 'subject_id', 'field', 'expires_at'], 'sensitive_reveals_active_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sensitive_reveals');
    }
};
