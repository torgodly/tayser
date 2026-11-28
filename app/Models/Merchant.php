<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Organizations\MerchantStatus;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\IsOrganization;
use App\Models\Contracts\Organization;
use Database\Factories\MerchantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A store selling on installments. `rate_bps` is Tayser's percentage p (ADR 0002).
 *
 * @property int $id
 * @property string $public_id
 * @property string $legal_name
 * @property string $trade_name
 * @property int $rate_bps
 * @property bool $is_cash_enabled
 * @property MerchantStatus $status
 * @property string|null $suspension_reason
 * @property Carbon|null $installment_selling_suspended_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Fillable([
    'legal_name', 'trade_name', 'rate_bps', 'is_cash_enabled', 'status', 'suspension_reason',
    'installment_selling_suspended_at',
])]
#[RouteKey('public_id')]
class Merchant extends Model implements Organization
{
    /** @use HasFactory<MerchantFactory> */
    use HasFactory, HasPublicId, IsOrganization;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_cash_enabled' => false,
        'status' => 'pending_activation',
        'suspension_reason' => null,
        'installment_selling_suspended_at' => null,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rate_bps' => 'integer',
            'is_cash_enabled' => 'boolean',
            'status' => MerchantStatus::class,
            'installment_selling_suspended_at' => 'datetime',
        ];
    }

    public function displayName(): string
    {
        return $this->trade_name;
    }

    /**
     * @return HasMany<Branch, $this>
     */
    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }

    /**
     * Tayser's share earned on this merchant's transferred installments and cash sales.
     *
     * @return HasMany<ShareAccrual, $this>
     */
    public function shareAccruals(): HasMany
    {
        return $this->hasMany(ShareAccrual::class);
    }
}
