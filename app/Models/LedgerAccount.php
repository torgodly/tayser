<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Ledger\LedgerAccountCode;
use App\Enums\Ledger\LedgerAccountType;
use App\Models\Concerns\HasPublicId;
use App\Support\Money\Lyd;
use Database\Factories\LedgerAccountFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * One account in an organization's book (merchant, bank or Tayser), from the seeded chart.
 *
 * @property int $id
 * @property string $public_id
 * @property string $book_type
 * @property int $book_id
 * @property LedgerAccountCode $code
 * @property string $name_ar
 * @property string $name_en
 * @property LedgerAccountType $type
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Merchant|Bank|TayserOrganization $book
 */
#[Fillable(['code', 'name_ar', 'name_en', 'type'])]
#[RouteKey('public_id')]
class LedgerAccount extends Model
{
    /** @use HasFactory<LedgerAccountFactory> */
    use HasFactory, HasPublicId;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'code' => LedgerAccountCode::class,
            'type' => LedgerAccountType::class,
        ];
    }

    /**
     * @return MorphTo<Merchant|Bank|TayserOrganization, $this>
     */
    public function book(): MorphTo
    {
        /** @var MorphTo<Merchant|Bank|TayserOrganization, $this> */
        return $this->morphTo();
    }

    /**
     * @return HasMany<JournalLine, $this>
     */
    public function lines(): HasMany
    {
        return $this->hasMany(JournalLine::class);
    }

    public function name(?string $locale = null): string
    {
        return ($locale ?? app()->getLocale()) === 'ar' ? $this->name_ar : $this->name_en;
    }

    /**
     * Debits minus credits turned to the account's normal side, so a growing balance is positive.
     */
    public function balanceFrom(int $debitDirham, int $creditDirham): Lyd
    {
        $net = $debitDirham - $creditDirham;

        return Lyd::ofDirham($this->type->isDebitNormal() ? $net : -$net);
    }
}
