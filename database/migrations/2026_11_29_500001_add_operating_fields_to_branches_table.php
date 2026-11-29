<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A branch's city, weekly working hours and the after-hours auto-reply (MW-11.1).
     */
    public function up(): void
    {
        Schema::table('branches', function (Blueprint $table): void {
            $table->string('city', 60)->nullable();
            $table->json('working_hours')->nullable();
            $table->boolean('after_hours_reply_enabled')->default(false);
            $table->string('after_hours_reply', 500)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('branches', function (Blueprint $table): void {
            $table->dropColumn(['city', 'working_hours', 'after_hours_reply_enabled', 'after_hours_reply']);
        });
    }
};
