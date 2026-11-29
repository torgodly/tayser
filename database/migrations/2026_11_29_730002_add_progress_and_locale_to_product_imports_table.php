<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Live progress of a queued import (rows processed so far; `total_rows` is now counted at upload) and the
     * uploader's locale, so the queue worker writes the row errors in the merchant's language.
     */
    public function up(): void
    {
        Schema::table('product_imports', function (Blueprint $table): void {
            $table->unsignedInteger('processed_rows')->default(0);
            $table->string('locale', 5)->default('ar');
        });
    }

    public function down(): void
    {
        Schema::table('product_imports', function (Blueprint $table): void {
            $table->dropColumn(['processed_rows', 'locale']);
        });
    }
};
