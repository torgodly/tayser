<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The status a Tayser freeze interrupted (active or suspended), so clearing the freeze returns
     * there and never lifts a bank suspension (ADR 0006, Customers QA fixes).
     */
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table): void {
            $table->string('status_before_freeze', 24)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table): void {
            $table->dropColumn('status_before_freeze');
        });
    }
};
