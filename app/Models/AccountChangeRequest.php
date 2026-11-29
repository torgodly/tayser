<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Transfers\AccountChangeRejectionReason;
use App\Models\Concerns\HasPublicId;
use App\States\Transfers\AccountChangeStatus;
use App\States\Transfers\BankConfirming;
use App\States\Transfers\TayserReview;
use Database\Factories\AccountChangeRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Spatie\ModelStates\HasStates;

/**
 * A move of a merchant's transfers to a new account (ACC-nnnn, GS9): confirmed by the owner's code,
 * verified by Tayser, confirmed by the bank of the new account. The onboarding account takes the
 * same path with no previous account (GS1-03). `bank_id` is the new account's bank, whose staff
 * confirm the beneficiary.
 *
 * @property int $id
 * @property string $public_id
 * @property int $merchant_id
 * @property int $transfer_account_id
 * @property int|null $previous_account_id
 * @property int $bank_id
 * @property int|null $requested_by_id
 * @property int|null $otp_challenge_id
 * @property AccountChangeStatus $status
 * @property Carbon|null $owner_confirmed_at
 * @property AccountChangeRejectionReason|null $rejection_reason
 * @property string|null $rejection_note
 * @property int|null $rejected_by_id
 * @property Carbon|null $decided_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Fillable([])]
#[Hidden(['id', 'merchant_id', 'transfer_account_id', 'previous_account_id', 'bank_id', 'requested_by_id', 'otp_challenge_id', 'rejected_by_id'])]
#[RouteKey('public_id')]
class AccountChangeRequest extends Model
{
    /** @use HasFactory<AccountChangeRequestFactory> */
    use HasFactory, HasPublicId, HasStates;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'previous_account_id' => null,
        'requested_by_id' => null,
        'owner_confirmed_at' => null,
        'rejection_reason' => null,
        'rejection_note' => null,
        'rejected_by_id' => null,
        'decided_at' => null,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => AccountChangeStatus::class,
            'owner_confirmed_at' => 'datetime',
            'rejection_reason' => AccountChangeRejectionReason::class,
            'decided_at' => 'datetime',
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
     * The new account.
     *
     * @return BelongsTo<TransferAccount, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(TransferAccount::class, 'transfer_account_id');
    }

    /**
     * @return BelongsTo<TransferAccount, $this>
     */
    public function previousAccount(): BelongsTo
    {
        return $this->belongsTo(TransferAccount::class, 'previous_account_id');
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
    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by_id');
    }

    /**
     * The code sent for these details; only it confirms them (a replacement sends a new one).
     *
     * @return BelongsTo<OtpChallenge, $this>
     */
    public function otpChallenge(): BelongsTo
    {
        return $this->belongsTo(OtpChallenge::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function rejectedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by_id');
    }

    /**
     * Requests the owner confirmed that are still under review: transfers wait for them (GS9-01).
     *
     * @param  Builder<self>  $query
     */
    public function scopePausingTransfers(Builder $query): void
    {
        $query->whereIn('status', [TayserReview::$name, BankConfirming::$name]);
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->whereIn('status', AccountChangeStatus::openValues());
    }

    public function reference(): string
    {
        return 'ACC-'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }
}
