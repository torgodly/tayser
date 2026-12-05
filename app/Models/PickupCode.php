<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use App\Settings\OperationsSettings;
use Carbon\CarbonInterface;
use Database\Factories\PickupCodeFactory;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * The customer's handover code for an order (R7.4, MW-1.4), the operations setting `pickup_code_length` digits. Staff find it by its keyed
 * hash, unique among the store's unused codes; the code itself is encrypted so the customer app
 * can show it again. Three wrong attempts lock it for 15 minutes.
 *
 * @property int $id
 * @property string $public_id
 * @property int $order_id
 * @property int $merchant_id
 * @property string $code_hash
 * @property string $code
 * @property int $attempts
 * @property Carbon|null $locked_until
 * @property Carbon $issued_at
 * @property Carbon|null $used_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Order $order
 */
#[Hidden(['id', 'order_id', 'merchant_id', 'code_hash', 'code', 'attempts'])]
class PickupCode extends Model
{
    /** @use HasFactory<PickupCodeFactory> */
    use HasFactory, HasPublicId;

    public const int MAX_ATTEMPTS = 3;

    public const int LOCK_MINUTES = 15;

    /**
     * Digits of a newly issued code (the operations setting `pickup_code_length`, 4 to 8, 4 by
     * default). Codes issued under another length keep theirs and stay valid (PickupCodeCheck::isWellFormed).
     */
    public static function length(): int
    {
        return max(OperationsSettings::PICKUP_CODE_MIN_LENGTH, min(OperationsSettings::PICKUP_CODE_MAX_LENGTH, app(OperationsSettings::class)->pickup_code_length));
    }

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'attempts' => 0,
        'locked_until' => null,
        'used_at' => null,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'code' => 'encrypted',
            'attempts' => 'integer',
            'locked_until' => 'datetime',
            'issued_at' => 'datetime',
            'used_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * The lookup hash of a code within a store, so equal codes of two stores never collide.
     */
    public static function hashFor(int $merchantId, string $code): string
    {
        return hash_hmac('sha256', $merchantId.':'.trim($code), (string) config('app.key'));
    }

    public function isLocked(CarbonInterface $now): bool
    {
        return $this->locked_until !== null && $this->locked_until->isAfter($now);
    }

    public function matches(string $code): bool
    {
        return hash_equals($this->code_hash, self::hashFor($this->merchant_id, $code));
    }

    public function attemptsLeft(): int
    {
        return max(self::MAX_ATTEMPTS - $this->attempts, 0);
    }
}
