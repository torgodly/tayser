<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Arabic agreement in the MW screens (MW3 QA M5, M8). The customer's gender (optional; the copy falls back to the
     * generic masculine) and, per product, the common noun the copy names it by with its grammatical gender («الغسالة»,
     * feminine), so a sold-out window reads «نفدت الغسالة في فرع قرجي». Both nullable: nothing else depends on them.
     */
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table): void {
            $table->string('gender', 6)->nullable();
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->string('noun', 40)->nullable();
            $table->string('grammatical_gender', 9)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn(['noun', 'grammatical_gender']);
        });

        Schema::table('customers', function (Blueprint $table): void {
            $table->dropColumn('gender');
        });
    }
};
