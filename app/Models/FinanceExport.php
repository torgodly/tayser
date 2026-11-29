<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Billing\FinanceExportType;
use App\Models\Concerns\HasPublicId;
use Carbon\CarbonInterface;
use Database\Factories\FinanceExportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * A finance file someone exported (MW-7.6 «تم حفظ الملف», A-7.3): the Excel file on the private
 * disk, who asked for it and for which period. A share link stores only its token's HMAC hash and
 * stops working after 7 days.
 *
 * @property int $id
 * @property string $public_id
 * @property string $organization_type
 * @property int $organization_id
 * @property int|null $merchant_id
 * @property int $requested_by_id
 * @property FinanceExportType $type
 * @property Carbon $period_from
 * @property Carbon $period_until
 * @property string $file_path
 * @property string $file_name
 * @property string|null $share_token_hash
 * @property Carbon|null $share_expires_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Merchant|null $merchant
 */
#[Fillable(['type', 'period_from', 'period_until', 'file_path', 'file_name'])]
#[Hidden(['id', 'organization_type', 'organization_id', 'merchant_id', 'requested_by_id', 'file_path', 'share_token_hash'])]
#[RouteKey('public_id')]
class FinanceExport extends Model
{
    /** @use HasFactory<FinanceExportFactory> */
    use HasFactory, HasPublicId;

    public const int SHARE_DAYS = 7;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'merchant_id' => null,
        'share_token_hash' => null,
        'share_expires_at' => null,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => FinanceExportType::class,
            'period_from' => 'date',
            'period_until' => 'date',
            'share_expires_at' => 'datetime',
        ];
    }

    /**
     * The organization whose staff exported it (a merchant or Tayser).
     *
     * @return MorphTo<Model, $this>
     */
    public function organization(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * The store the file is about, when it is about one.
     *
     * @return BelongsTo<Merchant, $this>
     */
    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by_id');
    }

    /**
     * Share tokens are stored as their HMAC (app key), never in plain text.
     */
    public static function shareTokenHash(string $token): string
    {
        return hash_hmac('sha256', $token, (string) config('app.key'));
    }

    public function isShared(CarbonInterface $now): bool
    {
        return $this->share_expires_at !== null && $this->share_expires_at->isAfter($now);
    }
}
