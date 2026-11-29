<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Models\Contracts\CollectedInstallment;
use App\Models\OrderItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A test-only collected installment of an order line, standing in for the Plans domain's
 * installment until it exists.
 *
 * @property int $id
 * @property int $order_item_id
 * @property-read OrderItem $orderItem
 */
final class FakeCollectedInstallment extends Model implements CollectedInstallment
{
    public $timestamps = false;

    protected $guarded = [];

    public static function of(OrderItem $item): self
    {
        Relation::morphMap(['fake_collected_installment' => self::class]);

        if (! Schema::hasTable('fake_collected_installments')) {
            Schema::create('fake_collected_installments', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('order_item_id');
            });
        }

        return self::query()->create(['order_item_id' => $item->id]);
    }

    public static function orderItemPath(): string
    {
        return 'orderItem';
    }

    /**
     * @return BelongsTo<OrderItem, $this>
     */
    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function collectedOrderItem(): ?OrderItem
    {
        return $this->orderItem;
    }
}
