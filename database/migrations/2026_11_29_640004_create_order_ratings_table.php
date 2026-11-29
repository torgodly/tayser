<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The customer's rating of a delivered order (GS6-06): 1–5 stars and an optional comment,
     * once per order, shown on the store page. The store keeps a running count and star total.
     */
    public function up(): void
    {
        Schema::create('order_ratings', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('order_id')->unique()->constrained('orders')->restrictOnDelete();
            $table->foreignId('merchant_id')->constrained('merchants')->restrictOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->rawColumn('stars', 'smallint check (stars between 1 and 5)');
            $table->string('comment', 500)->nullable();
            $table->dateTimeTz('created_at');

            $table->index(['merchant_id', 'created_at']);
            $table->index('customer_id');
        });

        Schema::table('merchants', function (Blueprint $table): void {
            $table->unsignedInteger('ratings_count')->default(0);
            $table->unsignedBigInteger('ratings_stars_total')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('merchants', function (Blueprint $table): void {
            $table->dropColumn(['ratings_count', 'ratings_stars_total']);
        });
        Schema::dropIfExists('order_ratings');
    }
};
