<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Catalog\ProductQuestionStatus;
use App\Models\Concerns\HasPublicId;
use Database\Factories\ProductQuestionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * A customer's question on a product (MW-10.2). The merchant's answer is public under the store
 * name; the asker's full name never is (only `asker_display_name`, e.g. «سالم و.»).
 *
 * @property int $id
 * @property string $public_id
 * @property int $product_id
 * @property string $asker_type
 * @property int $asker_id
 * @property string $asker_display_name
 * @property string $question
 * @property string|null $answer
 * @property int|null $answered_by_id
 * @property Carbon|null $answered_at
 * @property ProductQuestionStatus $status
 * @property string|null $hidden_reason
 * @property int|null $hidden_by_id
 * @property Carbon|null $hidden_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Product $product
 */
#[Fillable(['asker_display_name', 'question', 'answer', 'answered_at', 'status', 'hidden_reason', 'hidden_at'])]
#[RouteKey('public_id')]
class ProductQuestion extends Model
{
    /** @use HasFactory<ProductQuestionFactory> */
    use HasFactory, HasPublicId;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'answer' => null,
        'answered_by_id' => null,
        'answered_at' => null,
        'status' => 'unanswered',
        'hidden_reason' => null,
        'hidden_by_id' => null,
        'hidden_at' => null,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ProductQuestionStatus::class,
            'answered_at' => 'datetime',
            'hidden_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function asker(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function answeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'answered_by_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function hiddenBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'hidden_by_id');
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', ProductQuestionStatus::Published);
    }

    public function isHidden(): bool
    {
        return $this->status === ProductQuestionStatus::Hidden;
    }
}
