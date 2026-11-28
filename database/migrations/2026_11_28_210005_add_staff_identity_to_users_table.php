<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Turns the starter users table into staff identity (docs/domain.md §1): phone sign-in,
     * organization morph, branch, status and lockout. Columns are added nullable and then made
     * NOT NULL, so the migration refuses to run over rows it cannot fill (expand, then contract).
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->ulid('public_id')->nullable()->after('id');
            $table->string('phone', 20)->nullable()->after('name');
            $table->string('organization_type', 16)->nullable()->after('password');
            $table->foreignId('organization_id')->nullable()->after('organization_type')->constrained('organizations')->restrictOnDelete();
            $table->foreignId('branch_id')->nullable()->after('organization_id')->constrained('branches')->restrictOnDelete();
            $table->string('status', 16)->default('active')->after('branch_id');
            $table->unsignedSmallInteger('failed_sign_in_attempts')->default(0);
            $table->dateTimeTz('locked_until')->nullable();
            $table->dateTimeTz('last_login_at')->nullable();
            $table->dateTimeTz('suspended_at')->nullable();
            $table->foreignId('suspended_by_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('suspension_reason', 500)->nullable();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->ulid('public_id')->nullable(false)->change();
            $table->string('phone', 20)->nullable(false)->change();
            $table->string('organization_type', 16)->nullable(false)->change();
            $table->unsignedBigInteger('organization_id')->nullable(false)->change();
            $table->string('email')->nullable()->change();
            $table->string('password')->nullable()->change();

            $table->unique('public_id');
            $table->unique('phone');
            $table->index(['organization_id', 'status']);
            $table->index('branch_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropForeign(['organization_id']);
            $table->dropForeign(['branch_id']);
            $table->dropForeign(['suspended_by_id']);
            $table->dropUnique(['public_id']);
            $table->dropUnique(['phone']);
            $table->dropIndex(['organization_id', 'status']);
            $table->dropIndex(['branch_id']);
            $table->dropColumn([
                'public_id', 'phone', 'organization_type', 'organization_id', 'branch_id', 'status',
                'failed_sign_in_attempts', 'locked_until', 'last_login_at', 'suspended_at', 'suspended_by_id',
                'suspension_reason',
            ]);
        });
    }
};
