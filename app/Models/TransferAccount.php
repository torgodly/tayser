<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use App\Support\Transfers\Iban;
use Database\Factories\TransferAccountFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * A bank account a merchant is paid into (docs/domain.md §5). The IBAN is encrypted and shown masked
 * (`••• 5678`). Money may go to it only when Tayser verified the ownership and the bank confirmed
 * the beneficiary, and only while it is the merchant's active account (GS1-03).
 *
 * @property int $id
 * @property string $public_id
 * @property int $merchant_id
 * @property int $bank_id
 * @property string $iban
 * @property string $iban_hash
 * @property string $iban_last4
 * @property string $holder_name
 * @property bool $is_active
 * @property Carbon|null $tayser_verified_at
 * @property int|null $tayser_verified_by_id
 * @property Carbon|null $bank_confirmed_at
 * @property int|null $bank_confirmed_by_id
 * @property Carbon|null $deactivated_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Fillable(['holder_name'])]
#[Hidden(['id', 'merchant_id', 'bank_id', 'iban', 'iban_hash', 'tayser_verified_by_id', 'bank_confirmed_by_id'])]
#[RouteKey('public_id')]
class TransferAccount extends Model
{
    /** @use HasFactory<TransferAccountFactory> */
    use HasFactory, HasPublicId;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => false,
        'tayser_verified_at' => null,
        'tayser_verified_by_id' => null,
        'bank_confirmed_at' => null,
        'bank_confirmed_by_id' => null,
        'deactivated_at' => null,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'iban' => 'encrypted',
            'is_active' => 'boolean',
            'tayser_verified_at' => 'datetime',
            'bank_confirmed_at' => 'datetime',
            'deactivated_at' => 'datetime',
        ];
    }

    /**
     * Sets the encrypted IBAN together with its masked digits and lookup hash.
     */
    public function setIban(string $iban): static
    {
        $iban = Iban::normalise($iban);

        return $this->forceFill(['iban' => $iban, 'iban_hash' => Iban::hash($iban), 'iban_last4' => Iban::lastFour($iban)]);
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
    public function tayserVerifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tayser_verified_by_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function bankConfirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'bank_confirmed_by_id');
    }

    /**
     * The request that brought this account in.
     *
     * @return HasOne<AccountChangeRequest, $this>
     */
    public function changeRequest(): HasOne
    {
        return $this->hasOne(AccountChangeRequest::class);
    }

    /**
     * Accounts money may be sent to: active and confirmed by both Tayser and the bank.
     *
     * @param  Builder<self>  $query
     */
    public function scopeUsable(Builder $query): void
    {
        $query->where('is_active', true)->whereNotNull('tayser_verified_at')->whereNotNull('bank_confirmed_at');
    }

    public function isUsable(): bool
    {
        return $this->is_active && $this->tayser_verified_at !== null && $this->bank_confirmed_at !== null;
    }

    public function maskedIban(): string
    {
        return Iban::mask($this->iban_last4);
    }

    public function isSameAccountAs(string $iban): bool
    {
        return hash_equals($this->iban_hash, Iban::hash($iban));
    }
}
