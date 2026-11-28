<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('approval_requests', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('organization_type', 16);
            $table->foreignId('organization_id')->constrained('organizations')->restrictOnDelete();
            $table->string('approver_organization_type', 16);
            $table->foreignId('approver_organization_id')->constrained('organizations')->restrictOnDelete();
            $table->string('type', 48);
            $table->nullableMorphs('subject');
            $table->json('payload');
            $table->json('current_values');
            $table->foreignId('requested_by_id')->constrained('users')->restrictOnDelete();
            $table->string('reason', 500);
            $table->string('status', 16)->default('pending');
            $table->foreignId('decided_by_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTimeTz('decided_at')->nullable();
            $table->string('decision_note', 500)->nullable();
            $table->dateTimeTz('expires_at');
            $table->timestampsTz();

            $table->index(['organization_id', 'status', 'created_at']);
            $table->index(['approver_organization_id', 'status', 'created_at']);
            $table->index(['status', 'expires_at']);
            $table->index('requested_by_id');
        });

        // At most one pending request per organization, type and subject (enforced on both engines).
        DB::statement(
            'create unique index approval_requests_one_pending_unique on approval_requests '
            ."(organization_id, type, coalesce(subject_type, ''), coalesce(subject_id, 0)) where status = 'pending'",
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_requests');
    }
};
