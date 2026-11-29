<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Why the officer replaced a recorded result from a corrected results file (B-5.2, wave 3 M3).
     */
    public function up(): void
    {
        Schema::table('deduction_discrepancies', function (Blueprint $table): void {
            $table->string('decision_note', 200)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('deduction_discrepancies', function (Blueprint $table): void {
            $table->dropColumn('decision_note');
        });
    }
};
