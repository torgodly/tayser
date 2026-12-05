<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * MW4 QA M2: a cash handover's difference was one signed column (expected − received), so a driver's surplus on
     * one order cancelled a shortfall on another. It becomes a shortfall (owed to the branch) and a surplus (handed
     * over in excess), both ≥ 0 and never netted. A settlement's amount becomes the size of the difference it cleared
     * (≥ 0); which side it was is the collection's.
     */
    public function up(): void
    {
        Schema::table('cash_collections', function (Blueprint $table): void {
            $table->rawColumn('shortfall_amount', 'bigint check (shortfall_amount >= 0)')->nullable();
            $table->rawColumn('surplus_amount', 'bigint check (surplus_amount >= 0)')->nullable();
        });

        DB::table('cash_collections')->whereNotNull('difference_amount')->update([
            'shortfall_amount' => DB::raw('case when difference_amount > 0 then difference_amount else 0 end'),
            'surplus_amount' => DB::raw('case when difference_amount < 0 then 0 - difference_amount else 0 end'),
        ]);
        DB::table('driver_cash_settlements')->where('amount', '<', 0)->update(['amount' => DB::raw('0 - amount')]);

        Schema::table('cash_collections', function (Blueprint $table): void {
            $table->dropColumn('difference_amount');
        });
    }

    public function down(): void
    {
        Schema::table('cash_collections', function (Blueprint $table): void {
            $table->bigInteger('difference_amount')->nullable();
        });

        DB::table('cash_collections')->whereNotNull('shortfall_amount')->update(['difference_amount' => DB::raw('shortfall_amount - surplus_amount')]);
        DB::table('driver_cash_settlements')->whereIn('cash_collection_id', DB::table('cash_collections')->where('surplus_amount', '>', 0)->select('id'))
            ->update(['amount' => DB::raw('0 - amount')]);

        Schema::table('cash_collections', function (Blueprint $table): void {
            $table->dropColumn(['shortfall_amount', 'surplus_amount']);
        });
    }
};
