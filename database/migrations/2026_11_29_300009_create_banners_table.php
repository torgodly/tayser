<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tayser's banners (A-6.1): a target (category, merchant or product), a placement, a schedule,
     * an optional city audience and a draft/published/withdrawn status. The image is media.
     */
    public function up(): void
    {
        Schema::create('banners', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('title', 60);
            $table->morphs('target');
            $table->string('placement', 16)->default('home');
            $table->unsignedSmallInteger('position')->default(1);
            $table->json('cities')->nullable();
            $table->dateTimeTz('starts_at');
            $table->dateTimeTz('ends_at');
            $table->string('status', 16)->default('draft');
            $table->foreignId('created_by_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('last_edited_by_id')->constrained('users')->restrictOnDelete();
            $table->dateTimeTz('published_at')->nullable();
            $table->timestampsTz();

            $table->index(['status', 'placement', 'starts_at', 'ends_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('banners');
    }
};
