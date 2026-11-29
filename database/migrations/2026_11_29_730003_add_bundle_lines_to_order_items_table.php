<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Bundles as order lines (ADR 0006 Orders §15). A line is either a variant or a bundle; a bundle line keeps a
     * snapshot of its items (the variant picked for each product, its name and options), and its stock is reserved
     * per item under the line's reference.
     */
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table): void {
            $table->foreignId('product_variant_id')->nullable()->change();
            $table->foreignId('bundle_id')->nullable()->constrained('bundles')->restrictOnDelete();
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('alter table order_items add constraint order_items_variant_or_bundle check ((product_variant_id is null) <> (bundle_id is null))');
        }

        Schema::create('order_item_components', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_item_id')->constrained('order_items')->cascadeOnDelete();
            $table->foreignId('product_variant_id')->constrained('product_variants')->restrictOnDelete();
            $table->string('name', 200);
            $table->string('options', 200)->nullable();
            $table->timestampsTz();

            $table->unique(['order_item_id', 'product_variant_id']);
            $table->index('product_variant_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_item_components');

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('alter table order_items drop constraint order_items_variant_or_bundle');
        }

        Schema::table('order_items', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('bundle_id');
        });
    }
};
