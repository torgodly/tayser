<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A customer's request to replace a defective product with the same one (MW5, GS10, docs/domain.md §4,
     * ADR 0006 Replacements): `EX-####`, the delivered line, the defect and the customer's photos (media library),
     * the store's 2-business-day answer, the inspection, the replacement reserved from branch stock and handed over by
     * a code, or a rejection the customer may dispute and Tayser arbitrates. One open request per order line.
     */
    public function up(): void
    {
        Schema::create('replacement_requests', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('reference', 16)->nullable()->unique();
            $table->foreignId('merchant_id')->constrained('merchants')->restrictOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->foreignId('order_id')->constrained('orders')->restrictOnDelete();
            $table->foreignId('order_item_id')->constrained('order_items')->restrictOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('product_variant_id')->constrained('product_variants')->restrictOnDelete();
            $table->string('status', 32);
            $table->string('defect_summary', 120);
            $table->string('defect_description', 1000);
            $table->dateTimeTz('delivered_at');
            $table->boolean('within_window');
            $table->dateTimeTz('respond_by');
            $table->string('inspection_method', 32)->nullable();
            $table->boolean('goodwill')->default(false);
            $table->dateTimeTz('accepted_at')->nullable();
            $table->foreignId('accepted_by_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTimeTz('received_at')->nullable();
            $table->dateTimeTz('inspection_by')->nullable();
            $table->dateTimeTz('decided_at')->nullable();
            $table->foreignId('decided_by_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('rejection_reason', 32)->nullable();
            $table->string('rejection_note', 500)->nullable();
            $table->dateTimeTz('dispute_by')->nullable();
            $table->dateTimeTz('supplier_ordered_at')->nullable();
            $table->foreignId('replacement_branch_id')->nullable()->constrained('branches')->restrictOnDelete();
            $table->string('stock_reference', 64)->nullable();
            $table->dateTimeTz('replacement_ready_at')->nullable();
            $table->char('handover_code_hash', 64)->nullable();
            $table->text('handover_code')->nullable();
            $table->unsignedTinyInteger('handover_attempts')->default(0);
            $table->dateTimeTz('handover_locked_until')->nullable();
            $table->dateTimeTz('replaced_at')->nullable();
            $table->foreignId('replaced_by_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTimeTz('disputed_at')->nullable();
            $table->string('dispute_note', 1000)->nullable();
            $table->dateTimeTz('escalated_at')->nullable();
            $table->string('escalation_reason', 32)->nullable();
            $table->string('arbitration_decision', 32)->nullable();
            $table->string('arbitration_note', 1000)->nullable();
            $table->dateTimeTz('arbitrated_at')->nullable();
            $table->foreignId('arbitrated_by_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTimeTz('replace_by')->nullable();
            $table->dateTimeTz('closed_at')->nullable();
            $table->timestampsTz();

            $table->index(['merchant_id', 'status']);
            $table->index(['branch_id', 'status']);
            $table->index(['status', 'respond_by']);
            $table->index('order_id');
            $table->index('order_item_id');
            $table->index('customer_id');
            $table->index('product_variant_id');
            $table->index('replacement_branch_id');
            $table->index('accepted_by_id');
            $table->index('decided_by_id');
            $table->index('replaced_by_id');
            $table->index('arbitrated_by_id');
        });

        DB::statement("create unique index replacement_requests_open_item_unique on replacement_requests (order_item_id) where status not in ('replaced', 'rejected')");
    }

    public function down(): void
    {
        Schema::dropIfExists('replacement_requests');
    }
};
