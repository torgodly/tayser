<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Enums\Billing\BillingRefusalReason;
use App\Exceptions\Billing\BillingRefused;
use App\Models\FinanceExport;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Resolves a share link (MW-7.6) to its file while the link is valid: the token's hash matches and
 * fewer than 7 days have passed. Anything else is refused the same way, so a guess learns nothing.
 * The download route streams `file_path` from the private disk.
 */
class OpenSharedFinanceExport
{
    use AsAction;

    public function handle(string $token): FinanceExport
    {
        $export = $token === '' ? null : FinanceExport::query()->where('share_token_hash', FinanceExport::shareTokenHash($token))->first();

        if ($export === null || ! $export->isShared(now())) {
            throw new BillingRefused(BillingRefusalReason::ShareLinkUnavailable);
        }

        return $export;
    }
}
