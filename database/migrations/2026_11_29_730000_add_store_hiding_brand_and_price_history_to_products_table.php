<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * MW-2.0/2.2 additions to products: the merchant's own «إخفاء» (separate from Tayser's moderation hide), the
     * brand and the warranty in months, and the last merchant price change with the prices it replaced (the
     * «تم تحديث السعر» badge). All nullable: existing products have none of them.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dateTimeTz('hidden_by_merchant_at')->nullable();
            $table->string('brand', 80)->nullable();
            $table->unsignedSmallInteger('warranty_months')->nullable();
            $table->dateTimeTz('price_changed_at')->nullable();
            $table->bigInteger('previous_installment_amount')->nullable();
            $table->bigInteger('previous_cash_amount')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn(['hidden_by_merchant_at', 'brand', 'warranty_months', 'price_changed_at', 'previous_installment_amount', 'previous_cash_amount']);
        });
    }
};
