<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Whether the merchant confirmed, when uploading, that the file may move prices by more than
     * 30%; otherwise such rows are refused (ADR 0006, Catalog QA fixes).
     */
    public function up(): void
    {
        Schema::table('product_imports', function (Blueprint $table): void {
            $table->boolean('confirm_large_price_changes')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('product_imports', function (Blueprint $table): void {
            $table->dropColumn('confirm_large_price_changes');
        });
    }
};
