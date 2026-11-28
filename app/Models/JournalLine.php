<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\IsAppendOnly;
use App\Support\Database\AppendOnlyBuilder;
use App\Support\Money\Lyd;
use Database\Factories\JournalLineFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * One debit or credit of a journal entry. The counterparty (a customer, merchant, bank or driver)
 * lets statements and aging be read per party.
 *
 * @property int $id
 * @property string $public_id
 * @property int $journal_entry_id
 * @property int $ledger_account_id
 * @property int $debit_amount
 * @property int $credit_amount
 * @property string|null $counterparty_type
 * @property int|null $counterparty_id
 * @property string|null $description
 * @property-read JournalEntry $entry
 * @property-read LedgerAccount $account
 */
#[Fillable(['debit_amount', 'credit_amount', 'description'])]
#[RouteKey('public_id')]
#[UseEloquentBuilder(AppendOnlyBuilder::class)]
class JournalLine extends Model
{
    /** @use HasFactory<JournalLineFactory> */
    use HasFactory, HasPublicId, IsAppendOnly;

    public $timestamps = false;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'counterparty_type' => null,
        'counterparty_id' => null,
        'description' => null,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'debit_amount' => 'integer',
            'credit_amount' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<JournalEntry, $this>
     */
    public function entry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class, 'journal_entry_id');
    }

    /**
     * @return BelongsTo<LedgerAccount, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(LedgerAccount::class, 'ledger_account_id');
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function counterparty(): MorphTo
    {
        return $this->morphTo();
    }

    public function debit(): Lyd
    {
        return Lyd::ofDirham($this->debit_amount);
    }

    public function credit(): Lyd
    {
        return Lyd::ofDirham($this->credit_amount);
    }
}
