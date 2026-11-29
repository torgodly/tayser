<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Models\TayserInvoice;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * One invoice with its calculation (MW-7.1, A-7.1): the two lines with their bases and rate, the
 * payments that settled it (reference, method, date) and its reminders. Eager loaded in a fixed
 * number of queries.
 */
class ShowTayserInvoice
{
    use AsAction;

    public function handle(User $actor, TayserInvoice $invoice): TayserInvoice
    {
        Gate::forUser($actor)->authorize('view', $invoice);

        return $invoice->load(['merchant', 'allocations' => fn ($allocations) => $allocations->orderBy('id')->with('payment')]);
    }
}
