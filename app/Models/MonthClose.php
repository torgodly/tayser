<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Database\Factories\MonthCloseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A bank's closed deduction month (docs/domain.md §5, B-5.4), with the figures it closed on.
 *
 * @property int $id
 * @property string $public_id
 * @property int $bank_id
 * @property Carbon $month
 * @property int $succeeded_count
 * @property int $succeeded_amount
 * @property int $failed_count
 * @property int $failed_amount
 * @property int $closed_by_id
 * @property Carbon $closed_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Fillable(['month', 'succeeded_count', 'succeeded_amount', 'failed_count', 'failed_amount', 'closed_at'])]
#[Hidden(['id', 'bank_id', 'closed_by_id'])]
#[RouteKey('public_id')]
class MonthClose extends Model
{
    /** @use HasFactory<MonthCloseFactory> */
    use HasFactory, HasPublicId;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'month' => 'date',
            'succeeded_count' => 'integer',
            'succeeded_amount' => 'integer',
            'failed_count' => 'integer',
            'failed_amount' => 'integer',
            'closed_at' => 'datetime',
        ];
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
    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by_id');
    }
}
