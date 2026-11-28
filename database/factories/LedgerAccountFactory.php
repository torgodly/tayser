<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Ledger\LedgerAccountCode;
use App\Models\Bank;
use App\Models\LedgerAccount;
use App\Models\Merchant;
use App\Models\TayserOrganization;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Defaults to a merchant's customer receivables account. Prefer OpenLedgerBook for whole charts.
 *
 * @extends Factory<LedgerAccount>
 */
class LedgerAccountFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return $this->attributesFor(LedgerAccountCode::CustomerReceivables) + [
            'book_type' => 'merchant',
            'book_id' => Merchant::factory(),
        ];
    }

    /**
     * The account with this code in the given organization's book.
     */
    public function forCode(LedgerAccountCode $code, Merchant|Bank|TayserOrganization $book): static
    {
        return $this->state($this->attributesFor($code) + [
            'book_type' => $book->getMorphClass(),
            'book_id' => $book->getKey(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function attributesFor(LedgerAccountCode $code): array
    {
        return [
            'code' => $code,
            'name_ar' => $code->label('ar'),
            'name_en' => $code->label('en'),
            'type' => $code->type(),
        ];
    }
}
