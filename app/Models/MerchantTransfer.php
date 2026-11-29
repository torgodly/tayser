<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Transfers\TransferPauseReason;
use App\Models\Concerns\HasPublicId;
use App\States\Transfers\MerchantTransferStatus\MerchantTransferStatus;
use App\Support\Money\Lyd;
use Database\Factories\MerchantTransferFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Spatie\ModelStates\HasStates;

/**
 * The bank's monthly transfer to a merchant (docs/domain.md §5, B-6.1, MW-6.3), referenced
 * `TR-1187`: the full amount of the installments it actually deducted in the month, never split
 * with Tayser (R3.1), paid on the bank's transfer day.
 *
 * @property int $id
 * @property string $public_id
 * @property int $bank_id
 * @property int $merchant_id
 * @property Carbon $month
 * @property Carbon $scheduled_on
 * @property int $amount
 * @property int $installment_count
 * @property MerchantTransferStatus $status
 * @property TransferPauseReason|null $paused_reason
 * @property string|null $failure_reason
 * @property int|null $transfer_account_id
 * @property string|null $bank_reference
 * @property int|null $executed_by_id
 * @property Carbon|null $sent_at
 * @property Carbon|null $payment_attempted_at
 * @property int|null $confirmed_by_id
 * @property Carbon|null $received_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Bank $bank
 * @property-read Merchant $merchant
 */
#[Fillable(['month', 'scheduled_on'])]
#[Hidden(['id', 'bank_id', 'merchant_id', 'transfer_account_id', 'executed_by_id', 'confirmed_by_id'])]
#[RouteKey('public_id')]
class MerchantTransfer extends Model
{
    /** @use HasFactory<MerchantTransferFactory> */
    use HasFactory, HasPublicId, HasStates;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'amount' => 0,
        'installment_count' => 0,
        'paused_reason' => null,
        'failure_reason' => null,
        'transfer_account_id' => null,
        'bank_reference' => null,
        'executed_by_id' => null,
        'sent_at' => null,
        'payment_attempted_at' => null,
        'confirmed_by_id' => null,
        'received_at' => null,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'month' => 'date',
            'scheduled_on' => 'date',
            'amount' => 'integer',
            'installment_count' => 'integer',
            'status' => MerchantTransferStatus::class,
            'paused_reason' => TransferPauseReason::class,
            'sent_at' => 'datetime',
            'payment_attempted_at' => 'datetime',
            'received_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Bank, $this>
     */
    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class);
    }

    /**
     * @return BelongsTo<Merchant, $this>
     */
    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    /**
     * @return HasMany<Installment, $this>
     */
    public function installments(): HasMany
    {
        return $this->hasMany(Installment::class);
    }

    /**
     * @return BelongsTo<TransferAccount, $this>
     */
    public function transferAccount(): BelongsTo
    {
        return $this->belongsTo(TransferAccount::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function executedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'executed_by_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by_id');
    }

    public function reference(): string
    {
        return sprintf('TR-%04d', $this->id);
    }

    public function amount(): Lyd
    {
        return Lyd::ofDirham($this->amount);
    }
}
