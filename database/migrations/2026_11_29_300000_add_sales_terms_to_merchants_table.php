<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The merchant's installment terms (docs/domain.md §1, rules R2.5): the plan lengths it offers
     * (a subset of 3/6/12) and the optional minimum and maximum monthly installment in dirham.
     */
    public function up(): void
    {
        Schema::table('merchants', function (Blueprint $table): void {
            $table->json('offered_plan_months')->nullable();
            $table->rawColumn('min_installment_amount', 'bigint check (min_installment_amount > 0)')->nullable();
            $table->rawColumn('max_installment_amount', 'bigint check (max_installment_amount > 0)')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('merchants', function (Blueprint $table): void {
            $table->dropColumn(['offered_plan_months', 'min_installment_amount', 'max_installment_amount']);
        });
    }
};
