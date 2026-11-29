<?php

declare(strict_types=1);

namespace App\Actions\Fulfilment;

use App\Models\Branch;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\User;
use App\Support\Fulfilment\CodeEntry;
use App\Support\Fulfilment\FulfilmentPresenter;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Staff enter the customer's code at a branch (MW-1.4 «رمز الاستلام · إدخال», or the code the
 * driver relays for a known order, MW-4.1) and see the order and its products to check before
 * the handover. Nothing is handed over yet; a wrong code counts as an attempt (3, then a
 * 15-minute lock), and another branch's code is refused with that branch's name (GS6-03).
 */
class PreviewHandover
{
    use AsAction;

    /**
     * @return array<string, mixed>
     */
    public function handle(User $actor, Branch $branch, string $code, ?Order $order = null): array
    {
        Gate::forUser($actor)->authorize('handOverAt', [Delivery::class, $branch]);

        return CodeEntry::attempt($actor, $branch, $code, $order, fn (Order $locked): array => FulfilmentPresenter::preview($locked));
    }
}
