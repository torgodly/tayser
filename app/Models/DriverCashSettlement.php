<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Fulfilment\CashSettlementMethod;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\IsAppendOnly;
use Database\Factories\DriverCashSettlementFactory;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * How a cash difference recorded against a driver was settled (MW-4.4): handed over later or
 * deducted by agreement, by whom and when. One per difference; written once, never changed.
 *
 * @property int $id
 * @property string $public_id
 * @property int $cash_collection_id
 * @property int $driver_id
 * @property int $amount
 * @property CashSettlementMethod $method
 * @property string|null $note
 * @property int $settled_by_id
 * @property Carbon $created_at
 * @property-read CashCollection $cashCollection
 * @property-read Driver $driver
 * @property-read User $settledBy
 */
#[Hidden(['id', 'cash_collection_id', 'driver_id', 'settled_by_id'])]
class DriverCashSettlement extends Model
{
    /** @use HasFactory<DriverCashSettlementFactory> */
    use HasFactory, HasPublicId, IsAppendOnly;

    public const null UPDATED_AT = null;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'note' => null,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'method' => CashSettlementMethod::class,
        ];
    }

    /**
     * @return BelongsTo<CashCollection, $this>
     */
    public function cashCollection(): BelongsTo
    {
        return $this->belongsTo(CashCollection::class);
    }

    /**
     * @return BelongsTo<Driver, $this>
     */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function settledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'settled_by_id');
    }
}
