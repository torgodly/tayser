<?php

declare(strict_types=1);

namespace App\Support\Fulfilment;

use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * The one-time outcome a delivery or driver step flashes for its result window (MW-4.1 «تم التعيين», MW-4.2
 * «أعدنا جدولة التوصيل», MW-4.3 «استلمت 3,410.00 د.ل», MW-4.4 toasts), then back to the page it came from.
 */
final class DeliveryOutcome
{
    /**
     * @param  array<string, mixed>  $details
     */
    public static function flash(string $kind, ?Order $order = null, array $details = []): RedirectResponse
    {
        Inertia::flash('delivery_result', [
            'kind' => $kind,
            ...($order === null ? [] : ['order' => ['public_id' => $order->public_id, 'reference' => $order->reference]]),
            ...$details,
        ]);

        return back();
    }
}
