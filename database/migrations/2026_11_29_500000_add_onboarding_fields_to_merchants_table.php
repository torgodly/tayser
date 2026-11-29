<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * What an approved application brings to the merchant (docs/domain.md §1, MW-0.4): the
     * commercial register number (one store per register), activity and city, the fulfilment ways,
     * and when the owner accepted the agreement and when Tayser suspended it.
     */
    public function up(): void
    {
        Schema::table('merchants', function (Blueprint $table): void {
            $table->string('cr_number', 32)->nullable()->unique();
            $table->string('activity', 80)->nullable();
            $table->string('city', 60)->nullable();
            $table->boolean('offers_pickup')->default(true);
            $table->boolean('offers_delivery')->default(false);
            $table->dateTimeTz('agreement_accepted_at')->nullable();
            $table->dateTimeTz('suspended_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('merchants', function (Blueprint $table): void {
            $table->dropUnique(['cr_number']);
            $table->dropColumn(['cr_number', 'activity', 'city', 'offers_pickup', 'offers_delivery', 'agreement_accepted_at', 'suspended_at']);
        });
    }
};
