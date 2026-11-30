<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Catalog\ProductImportFailure;
use App\Enums\Catalog\ProductImportStatus;
use App\Models\Concerns\HasPublicId;
use Database\Factories\ProductImportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * One Excel import of products into a branch (MW-2.3): row totals, new and updated counts, the
 * errors per row and a downloadable errors file. Valid rows are applied; invalid rows change
 * nothing. While it runs, `processed_rows` of `total_rows` (counted at upload) shows the progress.
 *
 * @property int $id
 * @property string $public_id
 * @property int $merchant_id
 * @property int $branch_id
 * @property int $uploaded_by_id
 * @property ProductImportStatus $status
 * @property int $total_rows
 * @property int $valid_rows
 * @property int $error_rows
 * @property int $created_count
 * @property int $updated_count
 * @property list<array{row: int, name?: string|null, sku?: string|null, messages: list<string>, issues?: list<array{problem: string, fix: string, severity: string}>}>|null $row_errors
 * @property ProductImportFailure|null $failure_reason
 * @property Carbon|null $finished_at
 * @property bool $confirm_large_price_changes
 * @property int $processed_rows
 * @property string $locale
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Merchant $merchant
 * @property-read Branch $branch
 * @property-read User $uploadedBy
 */
#[Fillable([
    'status', 'total_rows', 'valid_rows', 'error_rows', 'created_count', 'updated_count', 'row_errors',
    'failure_reason', 'finished_at',
])]
#[RouteKey('public_id')]
class ProductImport extends Model implements HasMedia
{
    /** @use HasFactory<ProductImportFactory> */
    use HasFactory, HasPublicId, InteractsWithMedia;

    public const string SOURCE = 'source';

    public const string ERRORS = 'errors';

    public const int MAX_KILOBYTES = 5120;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'processing',
        'total_rows' => 0,
        'valid_rows' => 0,
        'error_rows' => 0,
        'created_count' => 0,
        'updated_count' => 0,
        'row_errors' => null,
        'failure_reason' => null,
        'finished_at' => null,
        'confirm_large_price_changes' => false,
        'processed_rows' => 0,
        'locale' => 'ar',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ProductImportStatus::class,
            'total_rows' => 'integer',
            'valid_rows' => 'integer',
            'error_rows' => 'integer',
            'created_count' => 'integer',
            'updated_count' => 'integer',
            'row_errors' => 'array',
            'failure_reason' => ProductImportFailure::class,
            'finished_at' => 'datetime',
            'confirm_large_price_changes' => 'boolean',
            'processed_rows' => 'integer',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::SOURCE)->useDisk('local')->singleFile();
        $this->addMediaCollection(self::ERRORS)->useDisk('local')->singleFile();
    }

    /**
     * @return BelongsTo<Merchant, $this>
     */
    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by_id');
    }

    public function isProcessing(): bool
    {
        return $this->status === ProductImportStatus::Processing;
    }
}
