<?php

declare(strict_types=1);

namespace App\Support\Dashboard;

use App\Models\Merchant;
use App\Models\MerchantApplication;
use App\Models\TransferAccount;
use Carbon\CarbonImmutable;

/**
 * «خطوات التفعيل» on the home of a store still pending activation (MW-1.0 4103:43470): the commercial register and
 * the documents and branches (reviewed by Tayser when the application was approved), the transfer account (verified
 * by Tayser and confirmed by the bank), then the merchant agreement the owner confirms by code. Each step says who
 * acts and its detail line.
 */
final class StoreActivationSteps
{
    /**
     * @return list<array{key: string, done: bool, by: 'tayser'|'you', details: array<string, int|string|null>}>
     */
    public static function for(Merchant $merchant): array
    {
        $application = MerchantApplication::query()->where('merchant_id', $merchant->id)->latest('id')->first();
        $account = TransferAccount::query()->whereBelongsTo($merchant)->with('bank')->latest('id')->first();
        $expires = $application?->commercial_register['expires_on'] ?? null;

        return [
            [
                'key' => 'commercial_register',
                'done' => $merchant->cr_number !== null,
                'by' => 'tayser',
                'details' => ['year' => is_string($expires) ? CarbonImmutable::parse($expires)->year : null],
            ],
            [
                'key' => 'documents',
                'done' => $application?->reviewed_at !== null,
                'by' => 'tayser',
                'details' => ['documents' => $application?->media()->count() ?? 0, 'branches' => $merchant->branches()->count()],
            ],
            [
                'key' => 'transfer_account',
                'done' => $account?->tayser_verified_at !== null && $account->bank_confirmed_at !== null,
                'by' => 'tayser',
                'details' => ['bank' => $account?->bank->name],
            ],
            [
                'key' => 'agreement',
                'done' => $merchant->agreement_accepted_at !== null,
                'by' => 'you',
                'details' => [],
            ],
        ];
    }
}
