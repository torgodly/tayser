<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * When a staff member last dismissed the products list's «آخر استيراد» notice (MW-2.0): imports finished before
 * that moment no longer show it to them, on any device; a later import with rows to fix shows it again. Null until
 * then.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->timestamp('import_notice_dismissed_at')->nullable()->after('suspension_reason');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('import_notice_dismissed_at');
        });
    }
};
