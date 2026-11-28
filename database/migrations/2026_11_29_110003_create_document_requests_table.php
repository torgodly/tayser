<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Documents an officer asks for during activation (B-2.3); the upload lives on the private disk.
     */
    public function up(): void
    {
        Schema::create('document_requests', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('activation_request_id')->constrained('activation_requests')->restrictOnDelete();
            $table->string('type', 32);
            $table->string('note', 500)->nullable();
            $table->foreignId('requested_by_id')->constrained('users')->restrictOnDelete();
            $table->string('status', 16)->default('requested');
            $table->dateTimeTz('due_at');
            $table->dateTimeTz('extended_at')->nullable();
            $table->string('file_disk', 32)->nullable();
            $table->string('file_path')->nullable();
            $table->string('file_name')->nullable();
            $table->string('file_mime', 100)->nullable();
            $table->unsignedInteger('file_size')->nullable();
            $table->dateTimeTz('uploaded_at')->nullable();
            $table->dateTimeTz('expired_at')->nullable();
            $table->timestampsTz();

            $table->index(['status', 'due_at']);
            $table->index('activation_request_id');
            $table->index('requested_by_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_requests');
    }
};
