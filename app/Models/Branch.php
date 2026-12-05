<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Organizations\BranchAcceptanceMode;
use App\Enums\Organizations\BranchStatus;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\HasReplacementRequests;
use Database\Factories\BranchFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A merchant's physical store; branch staff only see their own branch.
 *
 * @property int $id
 * @property string $public_id
 * @property int $merchant_id
 * @property string $name
 * @property string|null $address
 * @property string|null $city
 * @property array<int, array{opens: string, closes: string}|null>|null $working_hours
 * @property bool $after_hours_reply_enabled
 * @property string|null $after_hours_reply
 * @property BranchAcceptanceMode $acceptance_mode
 * @property int $response_hours
 * @property BranchStatus $status
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Fillable(['name', 'address', 'city', 'working_hours', 'after_hours_reply_enabled', 'after_hours_reply', 'acceptance_mode', 'response_hours', 'status'])]
#[RouteKey('public_id')]
class Branch extends Model
{
    /** @use HasFactory<BranchFactory> */
    use HasFactory, HasPublicId, HasReplacementRequests;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'address' => null,
        'city' => null,
        'working_hours' => null,
        'after_hours_reply_enabled' => false,
        'after_hours_reply' => null,
        'acceptance_mode' => 'manual',
        'response_hours' => 24,
        'status' => 'setting_up',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'acceptance_mode' => BranchAcceptanceMode::class,
            'status' => BranchStatus::class,
            'response_hours' => 'integer',
            'working_hours' => 'array',
            'after_hours_reply_enabled' => 'boolean',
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
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * @return HasMany<Invitation, $this>
     */
    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class);
    }

    /**
     * @return HasMany<BranchStock, $this>
     */
    public function stocks(): HasMany
    {
        return $this->hasMany(BranchStock::class);
    }

    /**
     * @return HasMany<ProductImport, $this>
     */
    public function productImports(): HasMany
    {
        return $this->hasMany(ProductImport::class);
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * @return HasMany<SaleSession, $this>
     */
    public function saleSessions(): HasMany
    {
        return $this->hasMany(SaleSession::class);
    }

    /**
     * @return HasMany<Driver, $this>
     */
    public function drivers(): HasMany
    {
        return $this->hasMany(Driver::class);
    }

    /**
     * The cash of cash orders delivered from this branch (Fulfilment).
     *
     * @return HasMany<CashCollection, $this>
     */
    public function cashCollections(): HasMany
    {
        return $this->hasMany(CashCollection::class);
    }

    /**
     * Replacement pieces reserved from this branch's stock, for its own requests or another branch's (MW-5.4).
     *
     * @return HasMany<ReplacementRequest, $this>
     */
    public function replacementsFromStock(): HasMany
    {
        return $this->hasMany(ReplacementRequest::class, 'replacement_branch_id');
    }
}
