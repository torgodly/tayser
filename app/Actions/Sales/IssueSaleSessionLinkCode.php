<?php

declare(strict_types=1);

namespace App\Actions\Sales;

use App\Enums\Orders\OrderRefusalReason;
use App\Exceptions\Orders\OrderRefusal;
use App\Models\SaleSession;
use App\Models\User;
use App\States\Sales\SaleSessionStatus\Cart;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Shows a link code for the customer to scan from their app (MW-1.2 «رمز QR على الشاشة»): valid
 * 10 minutes, stored only as a keyed hash; a new code replaces the previous one. Returns the
 * plain code for the QR.
 */
class IssueSaleSessionLinkCode
{
    use AsAction;

    public const int CODE_LENGTH = 8;

    public function handle(User $seller, SaleSession $session): string
    {
        Gate::forUser($seller)->authorize('manage', $session);
        $code = strtoupper(Str::random(self::CODE_LENGTH));

        DB::transaction(function () use ($session, $code): void {
            $locked = SaleSession::query()->lockForUpdate()->findOrFail($session->id);

            if (! $locked->status instanceof Cart) {
                throw new OrderRefusal(OrderRefusalReason::SessionNotOpen);
            }

            $locked->forceFill([
                'link_code_hash' => SaleSession::hashLinkCode($code),
                'link_code_expires_at' => now()->addMinutes(SaleSession::LINK_CODE_MINUTES),
            ])->save();
        });

        return $code;
    }
}
