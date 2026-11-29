<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The four application fields the owner added (D8) that the approved store carries: the English store name, the
     * store's phone (E.164), the tax number (optional for small stores) and the owner's name as on their ID. All
     * nullable: stores created before D8 have none of them. The application keeps them in its step data.
     */
    public function up(): void
    {
        Schema::table('merchants', function (Blueprint $table): void {
            $table->string('trade_name_en', 120)->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('tax_number', 20)->nullable();
            $table->string('owner_name', 120)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('merchants', function (Blueprint $table): void {
            $table->dropColumn(['trade_name_en', 'phone', 'tax_number', 'owner_name']);
        });
    }
};
