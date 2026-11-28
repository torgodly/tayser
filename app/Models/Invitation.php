<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Carbon\CarbonInterface;
use Database\Factories\InvitationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Propaganistas\LaravelPhone\Casts\E164PhoneNumberCast;
use Propaganistas\LaravelPhone\PhoneNumber;

/**
 * A single-use, 7-day link that lets an invited staff member set a password and join.
 * Only the SHA-256 of the token is stored.
 *
 * @property int $id
 * @property string $public_id
 * @property string $organization_type
 * @property int $organization_id
 * @property int|null $branch_id
 * @property int $user_id
 * @property int $invited_by_id
 * @property string $role
 * @property PhoneNumber $phone
 * @property string $token_hash
 * @property Carbon $expires_at
 * @property Carbon|null $accepted_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Merchant|Bank|TayserOrganization $organization
 */
#[Fillable(['role', 'phone', 'token_hash', 'expires_at', 'accepted_at'])]
#[Hidden(['token_hash'])]
#[RouteKey('public_id')]
class Invitation extends Model
{
    /** @use HasFactory<InvitationFactory> */
    use HasFactory, HasPublicId;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['branch_id' => null, 'accepted_at' => null];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'phone' => E164PhoneNumberCast::class.':LY',
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
        ];
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    /**
     * @return MorphTo<Merchant|Bank|TayserOrganization, $this>
     */
    public function organization(): MorphTo
    {
        /** @var MorphTo<Merchant|Bank|TayserOrganization, $this> */
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * The invited user, who stays `invited` until acceptance.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function invitedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by_id');
    }

    public function isAccepted(): bool
    {
        return $this->accepted_at !== null;
    }

    public function isExpired(CarbonInterface $now): bool
    {
        return ! $this->expires_at->isAfter($now);
    }

    public function isUsable(CarbonInterface $now): bool
    {
        return ! $this->isAccepted() && ! $this->isExpired($now);
    }
}
