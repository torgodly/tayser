<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Enums\Governance\AuditEvent;
use App\Models\FinanceExport;
use App\Models\User;
use App\Support\Billing\BillingAudit;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Makes a share link for an exported file (MW-7.6 «نسخ رابط صالح 7 أيام»): a new random token,
 * valid 7 days, replacing any earlier link of the file. Only its HMAC hash is stored; the plain
 * token is returned once, for the page to build the link. Audited.
 */
class ShareFinanceExport
{
    use AsAction;

    public function handle(User $actor, FinanceExport $export): string
    {
        Gate::forUser($actor)->authorize('share', $export);

        $token = Str::random(48);
        $export->forceFill([
            'share_token_hash' => FinanceExport::shareTokenHash($token),
            'share_expires_at' => now()->addDays(FinanceExport::SHARE_DAYS),
        ])->save();

        BillingAudit::record(AuditEvent::FinanceExportShared, $actor, $export, after: ['expires_at' => $export->share_expires_at?->toIso8601String()]);

        return $token;
    }
}
