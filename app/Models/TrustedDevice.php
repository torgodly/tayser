<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Carbon\CarbonInterface;
use Database\Factories\TrustedDeviceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A browser a user confirmed with a one-time code; sign-ins from it skip the code.
 * Only the SHA-256 of the device token (kept in an encrypted cookie) is stored.
 *
 * @property int $id
 * @property string $public_id
 * @property int $user_id
 * @property string $fingerprint_hash
 * @property string $name
 * @property string|null $ip_address
 * @property Carbon $first_seen_at
 * @property Carbon $last_seen_at
 * @property Carbon $expires_at
 * @property int $failed_sign_in_attempts
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Fillable(['fingerprint_hash', 'name', 'ip_address', 'first_seen_at', 'last_seen_at', 'expires_at'])]
#[Hidden(['fingerprint_hash'])]
#[RouteKey('public_id')]
class TrustedDevice extends Model
{
    /** @use HasFactory<TrustedDeviceFactory> */
    use HasFactory, HasPublicId;

    /** A browser stays trusted this long, then needs a new code (ADR 0005). */
    public const int LIFETIME_DAYS = 90;

    /** Wrong passwords on a trusted browser before its trust is revoked. */
    public const int MAX_FAILURES = 5;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['failed_sign_in_attempts' => 0];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'first_seen_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'expires_at' => 'datetime',
            'failed_sign_in_attempts' => 'integer',
        ];
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    /**
     * Devices whose trust has not run out.
     *
     * @param  Builder<self>  $query
     */
    public function scopeActiveAt(Builder $query, CarbonInterface $now): void
    {
        $query->where('expires_at', '>', $now);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
