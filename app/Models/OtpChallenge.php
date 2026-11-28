<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Identity\OtpPurpose;
use App\Models\Concerns\HasPublicId;
use Carbon\CarbonInterface;
use Database\Factories\OtpChallengeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Propaganistas\LaravelPhone\Casts\E164PhoneNumberCast;
use Propaganistas\LaravelPhone\PhoneNumber;

/**
 * A 6-digit code sent by SMS: valid 5 minutes, 3 attempts, resend after 45 seconds (ADR 0003 §5).
 * Only a hash of the code is stored.
 *
 * @property int $id
 * @property string $public_id
 * @property PhoneNumber $phone
 * @property OtpPurpose $purpose
 * @property string $code_hash
 * @property int $attempts
 * @property Carbon $expires_at
 * @property Carbon $resend_available_at
 * @property Carbon|null $consumed_at
 * @property Carbon|null $invalidated_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Fillable(['phone', 'purpose', 'code_hash', 'attempts', 'expires_at', 'resend_available_at'])]
#[Hidden(['code_hash'])]
#[RouteKey('public_id')]
class OtpChallenge extends Model
{
    /** @use HasFactory<OtpChallengeFactory> */
    use HasFactory, HasPublicId;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['attempts' => 0, 'consumed_at' => null, 'invalidated_at' => null];

    public const int CODE_LENGTH = 6;

    public const int MAX_ATTEMPTS = 3;

    public const int TTL_SECONDS = 300;

    public const int RESEND_AFTER_SECONDS = 45;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'phone' => E164PhoneNumberCast::class.':LY',
            'purpose' => OtpPurpose::class,
            'attempts' => 'integer',
            'expires_at' => 'datetime',
            'resend_available_at' => 'datetime',
            'consumed_at' => 'datetime',
            'invalidated_at' => 'datetime',
        ];
    }

    /**
     * Challenges that can still be answered: not consumed, not replaced, attempts left.
     *
     * @param  Builder<self>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->whereNull('consumed_at')
            ->whereNull('invalidated_at')
            ->where('attempts', '<', self::MAX_ATTEMPTS);
    }

    public function isExpired(CarbonInterface $now): bool
    {
        return ! $this->expires_at->isAfter($now);
    }

    public function isExhausted(): bool
    {
        return $this->attempts >= self::MAX_ATTEMPTS;
    }

    public function isClosed(): bool
    {
        return $this->consumed_at !== null || $this->invalidated_at !== null;
    }

    public function remainingAttempts(): int
    {
        return max(0, self::MAX_ATTEMPTS - $this->attempts);
    }

    public function secondsUntilResend(CarbonInterface $now): int
    {
        return max(0, (int) ceil($now->diffInSeconds($this->resend_available_at, false)));
    }
}
