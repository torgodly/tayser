<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Billing\AutoDebitMandateStatus;
use App\Models\Concerns\HasPublicId;
use Database\Factories\AutoDebitMandateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * The owner's consent, given with a code, that the bank of the store's transfer account debits
 * Tayser's invoice from the monthly installment transfer (MW-7.2, GS8-05). The invoice reaches the
 * owner 5 days before the debit; the owner can stop it at any time.
 *
 * @property int $id
 * @property string $public_id
 * @property int $merchant_id
 * @property int $bank_id
 * @property AutoDebitMandateStatus $status
 * @property int $enabled_by_id
 * @property Carbon $enabled_at
 * @property int|null $stopped_by_id
 * @property Carbon|null $stopped_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Merchant $merchant
 * @property-read Bank $bank
 */
#[Fillable([])]
#[Hidden(['id', 'merchant_id', 'bank_id', 'enabled_by_id', 'stopped_by_id'])]
#[RouteKey('public_id')]
class AutoDebitMandate extends Model
{
    /** @use HasFactory<AutoDebitMandateFactory> */
    use HasFactory, HasPublicId;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'active',
        'stopped_by_id' => null,
        'stopped_at' => null,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => AutoDebitMandateStatus::class,
            'enabled_at' => 'datetime',
            'stopped_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Merchant, $this>
     */
    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    /**
     * @return BelongsTo<Bank, $this>
     */
    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function enabledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'enabled_by_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function stoppedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'stopped_by_id');
    }

    public function isActive(): bool
    {
        return $this->status === AutoDebitMandateStatus::Active;
    }
}
